<?php
// face_capture.php (Versi Penuh yang Telah Dibetulkan)
session_start();
require 'db_connect.php';

// ✅ PEMBETULAN UTAMA: Periksa $_GET['id'] (bukan staff_id)
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  // Tukar mesej ralat agar selaras dengan parameter yang dicari
  echo "<script>alert('Invalid ID parameter'); window.location.href='register.html';</script>";
  exit();
}

// Ambil nilai 'id' dari URL
$staff_id = intval($_GET['id']);

// ✅ PEMBETULAN KEDUA: Ambil data dari tabel 'users' (bukan 'register')
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
  // Mesej ini muncul apabila ID tidak dijumpai dalam tabel 'users'
  echo "<script>alert('Staff not found'); window.location.href='register.html';</script>";
  exit();
}

$user = $result->fetch_assoc();
$full_name = trim($user['first_name'] . ' ' . $user['last_name']);
// Sambungan HTML anda di bawah adalah OK

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Face Capture — <?php echo htmlspecialchars($full_name); ?></title>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #f4f6f8;
      margin: 0;
      padding: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }

    .card {
      background: #fff;
      border-radius: 10px;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
      padding: 20px;
      width: 460px;
      text-align: center;
    }

    video,
    canvas {
      border-radius: 8px;
      width: 420px;
      height: 315px;
      border: 1px solid #ddd;
      background: #000;
    }

    .controls {
      margin-top: 12px;
      display: flex;
      gap: 8px;
      justify-content: center;
    }

    button {
      background: #0b1e5a;
      color: #fff;
      border: none;
      padding: 10px 14px;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
    }

    button.secondary {
      background: #ccc;
      color: #111;
    }

    .note {
      font-size: 0.9rem;
      color: #555;
      margin-top: 8px;
    }
  </style>
</head>

<body>
  <div class="card">
    <h2>Capture Face for</h2>
    <h3 style="margin:6px 0 12px;color:#0b1e5a;"><?php echo htmlspecialchars($full_name); ?></h3>

    <video id="video" autoplay playsinline></video>
    <canvas id="canvas" style="display:none;"></canvas>

    <div class="controls">
      <button id="captureBtn">📸 Capture</button>
      <button id="retakeBtn" class="secondary" style="display:none;">↺ Retake</button>
      <button id="saveBtn" style="display:none;">💾 Save</button>
    </div>

    <p class="note">This photo will be stored for HR records only (not used for attendance).</p>

    <form id="saveForm" method="POST" action="save_face.php" style="display:none;">
      <input type="hidden" name="staff_id" value="<?php echo $staff_id; ?>">
      <input type="hidden" name="image_data" id="image_data">
    </form>


  </div>

  <script>
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const captureBtn = document.getElementById('captureBtn');
    const retakeBtn = document.getElementById('retakeBtn');
    const saveBtn = document.getElementById('saveBtn');
    const imageDataInput = document.getElementById('image_data');
    const saveForm = document.getElementById('saveForm');

    let stream;

    // ✅ Request camera
    async function initCamera() {
      try {
        stream = await navigator.mediaDevices.getUserMedia({
          video: {
            facingMode: "user"
          },
          audio: false
        });
        video.srcObject = stream;
      } catch (err) {
        alert('Camera access required to capture a face.\nError: ' + err.message);
      }
    }
    initCamera();

    captureBtn.addEventListener('click', () => {
      canvas.width = 420;
      canvas.height = 315;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
      // show captured preview in place of video
      video.style.display = 'none';
      canvas.style.display = 'block';
      // show retake & save
      retakeBtn.style.display = 'inline-block';
      saveBtn.style.display = 'inline-block';
      captureBtn.style.display = 'none';
    });

    retakeBtn.addEventListener('click', () => {
      // show camera again
      video.style.display = 'block';
      canvas.style.display = 'none';
      retakeBtn.style.display = 'none';
      saveBtn.style.display = 'none';
      captureBtn.style.display = 'inline-block';
    });

    saveBtn.addEventListener('click', () => {
      const dataUrl = canvas.toDataURL('image/jpeg', 0.9); // store as jpg
      imageDataInput.value = dataUrl;
      // submit via form POST to save_face.php
      saveForm.submit();
    });
  </script>
</body>

</html>