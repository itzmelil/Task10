<?php
require_once 'connection.php';

$weathers = [
    ['icon' => '☀️', 'name' => 'Sunny'],
    ['icon' => '🌤️', 'name' => 'Partly Cloudy'],
    ['icon' => '☁️', 'name' => 'Overcast'],
    ['icon' => '🌬️', 'name' => 'Windy'],
    ['icon' => '🌧️', 'name' => 'Rain'],
    ['icon' => '⛈️', 'name' => 'Stormy'],
    ['icon' => '❄️', 'name' => 'Snow'],
];

if (isset($_POST['create'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $place = $conn->real_escape_string($_POST['place']);
    $weather = $conn->real_escape_string($_POST['weather']);
    $date = $conn->real_escape_string($_POST['entry_date']);
    
    $sql = "INSERT INTO journal_entries (title, content, place, weather, entry_date) 
            VALUES ('$title', '$content', '$place', '$weather', '$date')";
    
    if ($conn->query($sql)) {
        $success = "Entry created successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $place = $conn->real_escape_string($_POST['place']);
    $weather = $conn->real_escape_string($_POST['weather']);
    $date = $conn->real_escape_string($_POST['entry_date']);
    
    $sql = "UPDATE journal_entries 
            SET title='$title', content='$content', place='$place', 
                weather='$weather', entry_date='$date' 
            WHERE id=$id";
    
    if ($conn->query($sql)) {
        $success = "Entry updated successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    if ($conn->query("DELETE FROM journal_entries WHERE id=$id")) {
        $success = "Entry deleted successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

$entries = $conn->query("SELECT * FROM journal_entries ORDER BY entry_date DESC");

$edit = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM journal_entries WHERE id=$id");
    $edit = $result->fetch_assoc();
}

function getWeatherIcon($weatherName, $weathers) {
    foreach ($weathers as $w) {
        if ($w['name'] === $weatherName) {
            return $w['icon'];
        }
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Journal</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
</head>
<body>

<div class="container">

    <header>
        <span class="badge"> Personal Journal</span>
        <h1>My <em>Journal</em></h1>
        <p class="subtitle">Create, read, update, and delete your journal entries</p>
    </header>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            ✓ <?php echo $success; ?>
            <button class="close-btn" onclick="this.parentElement.remove()">×</button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            ✕ <?php echo $error; ?>
            <button class="close-btn" onclick="this.parentElement.remove()">×</button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <span><?php echo $edit ? '' : ''; ?></span>
            <h2><?php echo $edit ? 'Edit Entry' : 'New Journal Entry'; ?></h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <?php if ($edit): ?>
                    <input type="hidden" name="id" value="<?php echo $edit['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" 
                           value="<?php echo $edit ? htmlspecialchars($edit['title']) : ''; ?>" 
                           placeholder="Give your entry a title…" 
                           required>
                </div>

                <div class="two-cols">
                    <div class="form-group">
                        <label>📅 Date</label>
                        <input type="date" name="entry_date" 
                               value="<?php echo $edit ? $edit['entry_date'] : date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>📍 Location</label>
                        <input type="text" name="place" 
                               value="<?php echo $edit ? htmlspecialchars($edit['place']) : ''; ?>" 
                               placeholder="Where were you?">
                    </div>
                </div>

                <div class="form-group">
                    <label>🌤️ Weather</label>
                    <div class="weather-options">
                        <?php 
                        $current = $edit ? $edit['weather'] : '';
                        foreach ($weathers as $w): 
                            $checked = ($current === $w['name']) ? 'checked' : '';
                        ?>
                            <label class="weather-tag">
                                <input type="radio" name="weather" value="<?php echo $w['name']; ?>" <?php echo $checked; ?>>
                                <?php echo $w['icon']; ?> <?php echo $w['name']; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" placeholder="What's on your mind today?" required><?php echo $edit ? htmlspecialchars($edit['content']) : ''; ?></textarea>
                </div>

                <div class="buttons">
                    <?php if ($edit): ?>
                        <button type="submit" name="update" class="btn btn-primary">Save Changes</button>
                        <a href="index.php" class="btn btn-cancel">Cancel</a>
                    <?php else: ?>
                        <button type="submit" name="create" class="btn btn-primary">Create Entry</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header dark">
            <h2>All Journal Entries</h2>
        </div>
        <div class="card-body">
            <?php if ($entries->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Content</th>
                            <th>Location</th>
                            <th>Weather</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $entries->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="id-badge"><?php echo $row['id']; ?></span>
                                </td>
                                
                                <td>
                                    <div class="entry-title"><?php echo htmlspecialchars($row['title']); ?></div>
                                </td>
                                
                                <td>
                                    <div class="entry-content">
                                        <?php echo htmlspecialchars(substr($row['content'], 0, 80)); ?>…
                                    </div>
                                </td>
                                
                                <td>
                                    <?php if (!empty($row['place'])): ?>
                                        <span class="entry-location">
                                            📍 <?php echo htmlspecialchars($row['place']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="empty">—</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <?php if (!empty($row['weather'])): ?>
                                        <span class="entry-weather">
                                            <?php echo getWeatherIcon($row['weather'], $weathers); ?>
                                            <?php echo htmlspecialchars($row['weather']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="empty">—</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <span class="entry-date">
                                        <?php echo date('M d, Y', strtotime($row['entry_date'])); ?>
                                    </span>
                                </td>
                                
                                <td>
                                    <div class="action-btns">
                                        <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-edit">Edit</a>
                                        <a href="?delete=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-delete" 
                                           onclick="return confirm('Delete this entry?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <span>📝</span>
                    <p>No entries yet — write your first one above!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

</body>
</html>
<?php $conn->close(); ?>