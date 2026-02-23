<?php
require_once 'connection.php';

$weather_options = [
    ['emoji' => '☀️',  'label' => 'Sunny'],
    ['emoji' => '🌤️', 'label' => 'Partly Cloudy'],
    ['emoji' => '☁️',  'label' => 'Overcast'],
    ['emoji' => '🌬️', 'label' => 'Windy'],
    ['emoji' => '🌧️', 'label' => 'Rain'],
    ['emoji' => '⛈️', 'label' => 'Stormy'],
    ['emoji' => '❄️',  'label' => 'Snow'],
];

function weather_emoji($label, $options) {
    foreach ($options as $o) {
        if ($o['label'] === $label) return $o['emoji'];
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $title      = $conn->real_escape_string($_POST['title']);
    $content    = $conn->real_escape_string($_POST['content']);
    $place      = $conn->real_escape_string($_POST['place']      ?? '');
    $weather    = $conn->real_escape_string($_POST['weather']    ?? '');
    $entry_date = $conn->real_escape_string($_POST['entry_date'] ?? date('Y-m-d'));

    $sql = "INSERT INTO journal_entries (title, content, place, weather, entry_date)
            VALUES ('$title','$content','$place','$weather','$entry_date')";
    $conn->query($sql) ? $success = "Entry created successfully!" : $error = $conn->error;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id         = intval($_POST['id']);
    $title      = $conn->real_escape_string($_POST['title']);
    $content    = $conn->real_escape_string($_POST['content']);
    $place      = $conn->real_escape_string($_POST['place']      ?? '');
    $weather    = $conn->real_escape_string($_POST['weather']    ?? '');
    $entry_date = $conn->real_escape_string($_POST['entry_date'] ?? date('Y-m-d'));

    $sql = "UPDATE journal_entries
            SET title='$title', content='$content', place='$place',
                weather='$weather', entry_date='$entry_date'
            WHERE id=$id";
    $conn->query($sql) ? $success = "Entry updated successfully!" : $error = $conn->error;
}

if (isset($_GET['delete'])) {
    $id  = intval($_GET['delete']);
    $conn->query("DELETE FROM journal_entries WHERE id=$id")
        ? $success = "Entry deleted successfully!"
        : $error   = $conn->error;
}

$entries    = $conn->query("SELECT * FROM journal_entries ORDER BY entry_date DESC");
$edit_entry = null;
if (isset($_GET['edit'])) {
    $id     = intval($_GET['edit']);
    $res    = $conn->query("SELECT * FROM journal_entries WHERE id=$id");
    $edit_entry = $res->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Journal</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&family=Caveat:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page-wrap">

  <header class="site-header">
    <span class="site-header__eyebrow">📔 Personal Journal</span>
    <h1 class="site-header__title">My <em>Journal</em></h1>
    <p class="site-header__sub">Create, read, update, and delete your journal entries</p>
    <div class="site-header__rule"><span>✦</span></div>
  </header>

  <?php if (!empty($success)): ?>
    <div class="alert alert--success">
      ✓ &nbsp;<?php echo htmlspecialchars($success); ?>
      <button class="alert__close" onclick="this.parentElement.remove()">×</button>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert alert--error">
      ✕ &nbsp;<?php echo htmlspecialchars($error); ?>
      <button class="alert__close" onclick="this.parentElement.remove()">×</button>
    </div>
  <?php endif; ?>

  <div class="card">
    <div class="card__head">
      <span class="card__head-icon"><?php echo $edit_entry ? '✏️' : '➕'; ?></span>
      <span class="card__head-title"><?php echo $edit_entry ? 'Edit Entry' : 'New Journal Entry'; ?></span>
    </div>
    <div class="card__body">
      <form method="POST" action="">
        <?php if ($edit_entry): ?>
          <input type="hidden" name="id" value="<?php echo $edit_entry['id']; ?>">
        <?php endif; ?>

        <div class="form-field">
          <label for="title" class="form-label">Title</label>
          <input type="text" id="title" name="title" class="form-input"
                 placeholder="Give your entry a title…"
                 value="<?php echo $edit_entry ? htmlspecialchars($edit_entry['title']) : ''; ?>"
                 required>
        </div>

        <div class="form-grid-2">
          <div class="form-field" style="margin-bottom:0">
            <label for="entry_date" class="form-label">📅 Date</label>
            <input type="date" id="entry_date" name="entry_date" class="form-input"
                   value="<?php echo $edit_entry
                     ? htmlspecialchars($edit_entry['entry_date'])
                     : date('Y-m-d'); ?>">
          </div>
          <div class="form-field" style="margin-bottom:0">
            <label for="place" class="form-label">📍 Location</label>
            <input type="text" id="place" name="place" class="form-input"
                   placeholder="Where were you?"
                   value="<?php echo $edit_entry ? htmlspecialchars($edit_entry['place'] ?? '') : ''; ?>">
          </div>
        </div>

        <div class="weather-group">
          <span class="form-label">🌤️ Weather</span>
          <div class="weather-pills">
            <?php
            $cur = $edit_entry['weather'] ?? '';
            foreach ($weather_options as $w):
              $chk = ($cur === $w['label']) ? 'checked' : '';
            ?>
            <label class="weather-pill">
              <input type="radio" name="weather" value="<?php echo $w['label']; ?>" <?php echo $chk; ?>>
              <?php echo $w['emoji']; ?> <?php echo $w['label']; ?>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-field">
          <label for="content" class="form-label">Content</label>
          <textarea id="content" name="content" class="form-textarea"
                    placeholder="What's on your mind today?"
                    required><?php echo $edit_entry ? htmlspecialchars($edit_entry['content']) : ''; ?></textarea>
        </div>

        <div class="form-divider"></div>

        <div class="btn-row">
          <?php if ($edit_entry): ?>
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
    <div class="card__head card__head--dark">
      <span class="card__head-icon">📖</span>
      <span class="card__head-title">All Journal Entries</span>
    </div>
    <div class="card__body">

      <?php if ($entries->num_rows > 0): ?>
      <div class="table-wrap">
        <table class="entries-table">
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
          <?php while ($row = $entries->fetch_assoc()):
            $emoji = weather_emoji($row['weather'] ?? '', $weather_options);
          ?>
            <tr>
              <td><span class="id-chip"><?php echo $row['id']; ?></span></td>

              <td><div class="entry-title"><?php echo htmlspecialchars($row['title']); ?></div></td>

              <td>
                <div class="entry-content-preview">
                  <?php echo htmlspecialchars(mb_substr($row['content'], 0, 80)); ?>…
                </div>
              </td>

              <td>
                <?php if (!empty($row['place'])): ?>
                  <span class="entry-location">
                    📍 <?php echo htmlspecialchars($row['place']); ?>
                  </span>
                <?php else: ?>
                  <span class="entry-location-empty">—</span>
                <?php endif; ?>
              </td>

              <td>
                <?php if (!empty($row['weather'])): ?>
                  <span class="entry-weather">
                    <?php echo $emoji; ?> <?php echo htmlspecialchars($row['weather']); ?>
                  </span>
                <?php else: ?>
                  <span class="entry-weather-empty">—</span>
                <?php endif; ?>
              </td>

              <td>
                <span class="entry-date">
                  <?php echo date('M d, Y', strtotime($row['entry_date'])); ?>
                </span>
              </td>

              <td>
                <div class="actions-cell">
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
      </div>

      <?php else: ?>
        <div class="empty-state">
          <span class="empty-state__icon">📝</span>
          <p class="empty-state__text">No entries yet — write your first one above!</p>
        </div>
      <?php endif; ?>

    </div>
  </div>
</body>
</html>
<?php $conn->close(); ?>