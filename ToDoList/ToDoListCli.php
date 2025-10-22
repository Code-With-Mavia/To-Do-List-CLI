<?php
//TO-DO-LIST CLI IN PHP

// Global variables
$tasks = [];
$nextId = 1;
$priorityStatus = 
[
    "1" => "High",
    "2" => "Medium",
    "3" => "Low"
];
$fileName = "tasks.txt";

// TRAIT: LoadFromFile
trait LoadFromFile 
{
    public function loadFromFile($fileName, &$tasks, &$nextId) 
    {
        // If the file does not exist, exit the function
        if (!file_exists($fileName)) 
        {
            return NULL;
        }

        // Open the file for reading
        $file = fopen($fileName, "r");

        if ($file) 
        {
            while (($line = fgets($file)) !== false) 
            {
                $line = trim($line);

                // Skip empty lines or headers
                if ($line == "" || substr($line, 0, 2) == "ID") 
                {
                    continue;
                }

                // Split line by '|'
                $parts = explode("|", $line);

                // If we have 5 parts, we can build the task array
                if (count($parts) == 5) 
                {
                    $tasks[] = 
                    [
                        "id" => (int) trim($parts[0]),
                        "title" => trim($parts[1]),
                        "done" => trim($parts[2]) == "✔",
                        "priority" => trim($parts[3]),
                        "due" => trim($parts[4])
                    ];
                }
            }

            fclose($file);

            // Find the next ID
            if (!empty($tasks)) 
            {
                $maxId = 0;
                foreach ($tasks as $t) 
                {
                    if ($t["id"] > $maxId) 
                    {
                        $maxId = $t["id"];
                    }
                }
                $nextId = $maxId + 1;
            }
        }
    }
}

// TRAIT: SaveToFile
trait SaveToFile 
{
    public function saveToFile($fileName, $tasks) 
    {
        // Open the file for writing (this overwrites existing content)
        $file = fopen($fileName, "w");

        if ($file) 
        {
            // Write header
            fwrite($file, "ID  |Title                    |Status|   Priority |Due\n");
            fwrite($file, "------------------------------------------------------------\n");

            // Write each task line
            foreach ($tasks as $task) 
            {
                $status = $task["done"] ? "✔" : "❌";
                $line = str_pad($task["id"], 3) . " | " .
                        str_pad($task["title"], 20) . " | " .
                        $status . " | " .
                        str_pad($task["priority"], 7) . " | " .
                        $task["due"] . "\n";
                fwrite($file, $line);
            }

            fclose($file);
        }
    }
}
// TRAIT: AddTask

trait AddTask
{
    use SaveToFile; // to allow saving after adding a task

    public function addTask($command)
    {
        global $tasks, $nextId, $priorityStatus, $fileName;

        // Step 1: Check if the command is empty
        if (trim($command) == "") 
        {
            echo " No task provided!\n";
            return;
        }

        // Step 2: Split by ';' if multiple tasks are entered
        $taskEntries = explode(";", $command);

        foreach ($taskEntries as $entry) 
        {
            $entry = trim($entry);
            if ($entry == "") 
            {
                continue; // skip empty entries
            }

            // Step 3: Split words by space
            $parts = explode(" ", $entry);

            $taskPriority = "Medium"; // default
            $taskDue = "-"; // default

            // Step 4: Check if last part is a valid date (e.g., 2025-10-20)
            $last = end($parts);
            $dateParts = explode("-", $last);

            if (count($dateParts) == 3 && ctype_digit($dateParts[0]) && ctype_digit($dateParts[1]) && ctype_digit($dateParts[2])) 
            {
                $year = (int) $dateParts[0];
                $month = (int) $dateParts[1];
                $day = (int) $dateParts[2];

                // appluing a check so that the user inserts the date correctly otherwise default - is applied
                if ($year >= 2000 && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) 
                {
                    $taskDue = $last;
                    array_pop($parts); // remove from end
                }
            }

            // Step 5: Check if new last part is a priority number
            $last = end($parts);

            if (array_key_exists($last, $priorityStatus)) 
            {
                $taskPriority = $priorityStatus[$last];
                array_pop($parts);
            } else 
            {
                if (ctype_digit($last)) 
                {
                    echo " Invalid priority $last, defaulting to Medium.\n";
                }
            }

            // Step 6: Remaining words form the title
            $title = implode(" ", $parts);
            $title = trim($title);

            if ($title == "") 
            {
                echo " Empty title skipped.\n";
                continue;
            }

            // Step 7: Create the task and add it to the array
            $tasks[] = 
            [
                "id" => $nextId,
                "title" => $title,
                "done" => false,
                "priority" => $taskPriority,
                "due" => $taskDue
            ];

            echo "Task added: $title (Priority: $taskPriority, Due: $taskDue)\n";

            $nextId++;
        }

        // Step 8: Save tasks to file
        $this -> saveToFile($fileName, $tasks);
    }
}

// TRAIT: ListTheTasks in the text file
trait ListTheTasks 
{
    public function listTasks($fileName) 
    {
        if (!file_exists($fileName)) 
        {
            echo "No tasks found.\n";
            return;
        }

        $file = fopen($fileName, "r");

        
        echo "ID | Title | Status | Priority | Due Date\n";
       
        // Skip header lines (first two lines)
        $lineNumber = 0;
        while (($line = fgets($file)) !== false) 
        {
            $lineNumber++;

            // Skip the first two header lines
            if ($lineNumber <= 2) 
            {
                continue;
            }

            $line = trim($line);
            if (!empty($line)) 
            {
                echo $line . "\n";
            }
        }

        fclose($file);
    }
}

// TRAIT:  MarkTaskDoneUndone in the text file
trait MarkTaskDoneUndone
{
    use SaveToFile;

    // markDone function implementation
    public function markDone($ids)
    {
        global $tasks, $fileName;

        if (trim($ids) == "") 
        {
            echo "No task ID provided.\n";
            return;
        }

        // Split by comma (e.g., "1,2,3")
        $idList = explode(",", $ids);
        $taskFound = false;

        foreach ($idList as $idStr) 
        {
            $idStr = trim($idStr);
            if (!ctype_digit($idStr)) 
            {
                echo "Invalid ID '$idStr'. Skipped.\n";
                continue;
            }

            $taskId = (int)$idStr;

            foreach ($tasks as &$task) 
                {
                if ($task["id"] == $taskId) 
                {
                    if ($task["done"]) {
                        echo "Task {$taskId} is already marked done.\n";
                    } 
                    else 
                    {
                        $task["done"] = true;
                        echo "✔ Task {$taskId} marked done.\n";
                    }
                    $taskFound = true;
                    break;
                }
            }

            if (!$taskFound) 
            {
                echo "Task ID {$taskId} not found.\n";
            }
        }

        // Save after updating
        $this -> saveToFile($fileName, $tasks);
    }
    // markUnDone function implementation
    public function markUndone($ids)
    {
        global $tasks, $fileName;

        if (trim($ids) == "") 
        {
            echo "No task ID provided.\n";
            return;
        }

        $idList = explode(",", $ids);
        $taskFound = false;

        foreach ($idList as $idStr) 
        {
            $idStr = trim($idStr);
            if (!ctype_digit($idStr)) 
            {
                echo "Invalid ID '$idStr'. Skipped.\n";
                continue;
            }

            $taskId = (int)$idStr;

            foreach ($tasks as &$task) 
            {
                if ($task["id"] == $taskId) 
                {
                    if (!$task["done"]) 
                    {
                        echo "Task {$taskId} is already undone.\n";
                    } 
                    else 
                    {
                        $task["done"] = false;
                        echo "❌ Task {$taskId} marked undone.\n";
                    }
                    $taskFound = true;
                    break;
                }
            }

            if (!$taskFound) 
            {
                echo "❌ Task ID {$taskId} not found.\n";
            }
        }

        $this -> saveToFile($fileName, $tasks);
    }
}

// Trait for deleting a task
trait DeleteTheTasks 
{
    use SaveToFile;
    public function deleteTask($ids) 
    {
        global $tasks, $fileName;

        if (trim($ids) == "") 
        {
            echo " No task ID provided.\n";
            return;
        }

        $idList = explode(",", $ids);
        $deletedAny = false;

        foreach ($idList as $idStr) 
        {
            $idStr = trim($idStr);
            if (!ctype_digit($idStr)) 
            {
                echo " Invalid ID '$idStr'. Skipped.\n";
                continue;
            }

            $taskId = (int)$idStr;
            $found = false;

            $count = count($tasks);
            foreach ($tasks as $index => $task) 
            {
                if ($task["id"] == $taskId) 
                {
                    unset($tasks[$index]);
                    echo "Task {$taskId} has been deleted.\n";
                    $found = true;
                    $deletedAny = true;
                    break;
                }
            }

            if (!$found) 
            {
                echo "Task ID {$taskId} not found.\n";
            }
        }

        // Re-index the array to fix gaps after unset()
        $tasks = array_values($tasks);

        if ($deletedAny) 
        {
            $this -> saveToFile($fileName, $tasks);
        } 
        else 
        {
            echo " No tasks deleted.\n";
        }
    }
}

class ToDoList
{
    use LoadFromFile, SaveToFile, AddTask, ListTheTasks, MarkTaskDoneUndone,DeleteTheTasks;

    public function startToDoList()
    {
        global $tasks, $nextId, $priorityStatus, $fileName;

        $this -> loadFromFile($fileName, $tasks, $nextId);

        while (true) {
            $userInput = readline("Enter command: ");

            if (strtolower(trim($userInput)) == "quit") 
            {
                $this -> saveToFile($fileName, $tasks);
                echo "Tasks saved. Goodbye!\n";
                break;
            }

            // Split command
            $parts = explode(":", $userInput);
            // if no ':' found, assume first word is command
            if (count($parts) == 1) 
            {
                $words = explode(" ", $userInput);
                $command = strtolower(trim($words[0]));
                $arg = trim(implode(" ", array_slice($words, 1)));
            } 
            else 
            {
                $command = strtolower(trim($parts[0]));
                $arg = isset($parts[1]) ? trim($parts[1]) : "";
            }

            if ($command == "add") 
            {
                $this -> addTask($arg);
            } 
            elseif ($command == "done") 
            {
                $this -> markDone($arg);
            } 
            elseif ($command == "undone") 
            {
                $this -> markUndone($arg);
            } 
            elseif ($command == "list") 
            {
                $this -> listTasks($fileName);
            }
            elseif($command == "delete" || $command == "del")
            {
                $this -> deleteTask($arg);
            }
            else 
            {
                echo " Invalid command.\n";
            }
        }
    }
}

$work = new ToDoList();
$work -> startToDoList();
?>