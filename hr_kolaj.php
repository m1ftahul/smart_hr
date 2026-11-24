<?php
// hr_kolaj.php
require 'db_connect.php';

// load users list (for demo, get all users; you can restrict to employees only)
$usersRes = $conn->query("SELECT id, first_name, last_name, email FROM users ORDER BY id ASC");
$users = [];
while ($r = $usersRes->fetch_assoc()) {
  $users[] = $r;
}

// folder path (web accessible)
$folderRelative = 'hr_kolaj_faces/';
$folderFull = __DIR__ . DIRECTORY_SEPARATOR . $folderRelative;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>HR Kolaj — Attendance Records</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #f4f6f8;
      margin: 0;
      padding: 20px;
    }

    .wrap {
      max-width: 1000px;
      margin: 0 auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: #fff;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
    }

    th,
    td {
      padding: 14px 12px;
      text-align: left;
      border-bottom: 1px solid #f0f0f0;
    }

    th {
      background: #0b1e5a;
      color: #fff;
      font-weight: 600;
    }

    tr:last-child td {
      border-bottom: none;
    }

    .thumb {
      width: 60px;
      height: 60px;
      object-fit: cover;
      border-radius: 6px;
      border: 1px solid #ddd;
    }

    .btn {
      padding: 8px 12px;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      font-weight: 600;
    }

    .btn.view {
      background: #0b1e5a;
      color: #fff;
    }

    .btn.capture {
      background: #ffc107;
      color: #0d1a2f;
    }

    /* modal */
    .modal {
      position: fixed;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      background: rgba(0, 0, 0, 0.5);
      z-index: 999;
    }

    .modal .card {
      width: 90%;
      max-width: 600px;
      background: #fff;
      padding: 20px;
      border-radius: 10px;
      text-align: center;
    }

    .modal img {
      max-width: 100%;
      height: auto;
      border-radius: 8px;
    }

    .close {
      display: inline-block;
      margin-top: 12px;
      padding: 8px 12px;
      background: #ccc;
      border-radius: 8px;
      cursor: pointer;
    }
  </style>
</head>

<body>
  <div class="wrap">
    <h1>Attendance (Face Records) — HR</h1>
    <p>Click a row's View button to open the captured face (stored in <code><?php echo htmlspecialchars($folderRelative); ?></code>).</p>

    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Face</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u):
          $id = intval($u['id']);
          $file = $folderFull . 'staff_' . $id . '.jpg';
          $webpath = $folderRelative . 'staff_' . $id . '.jpg';
          $hasFace = file_exists($file);
        ?>
          <tr>
            <td><?php echo $id; ?></td>
            <td><?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?></td>
            <td><?php echo htmlspecialchars($u['email']); ?></td>
            <td>
              <?php if ($hasFace): ?>
                <img src="<?php echo htmlspecialchars($webpath); ?>" class="thumb" alt="face-<?php echo $id; ?>">
              <?php else: ?>
                —
              <?php endif; ?>
            </td>
            <td>
              <?php if ($hasFace): ?>
                <button class="btn view" data-img="<?php echo htmlspecialchars($webpath); ?>" data-name="<?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?>">View</button>
              <?php else: ?>
                <a class="btn capture" href="face_capture.php?staff_id=<?php echo $id; ?>">Capture</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Modal -->
  <div id="modal" class="modal" role="dialog" aria-hidden="true">
    <div class="card">
      <h3 id="modal-name"></h3>
      <img id="modal-img" src="" alt="Captured face">
      <div>
        <button id="closeModal" class="close">Close</button>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('click', function(e) {
      if (e.target.matches('.btn.view')) {
        const img = e.target.dataset.img;
        const name = e.target.dataset.name;
        document.getElementById('modal-img').src = img;
        document.getElementById('modal-name').textContent = name;
        document.getElementById('modal').style.display = 'flex';
      }
    });
    document.getElementById('closeModal').addEventListener('click', function() {
      document.getElementById('modal').style.display = 'none';
    });
    document.getElementById('modal').addEventListener('click', function(e) {
      if (e.target === this) this.style.display = 'none';
    });
  </script>
</body>

</html>