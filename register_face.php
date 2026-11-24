<?php
session_start();
// Pastikan anda mempunyai fail db_connect.php yang berfungsi
require_once "db_connect.php"; 
date_default_timezone_set('Asia/Kuala_Lumpur');

// 1. FIX: Mengisytiharkan pembolehubah sebelum digunakan
$message = null; 
$message_class = null;

// --- LOGIK MEMPROSES DESCRIPTOR DARI JAVASCRIPT ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'save_descriptor') {
    $employee_id_save = $_POST['employee_id'] ?? null;
    $descriptor_string = $_POST['descriptor'] ?? null; 

    if ($employee_id_save && $descriptor_string) {
        // Cek jika ID wujud dalam jadual users/auth
        $stmt_check = $conn->prepare("SELECT employee_id FROM auth_credentials WHERE employee_id = ?");
        $stmt_check->bind_param("s", $employee_id_save);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            // Logik UPSERT. Berfungsi HANYA JIKA employee_id adalah PRIMARY KEY.
            $stmt_upsert = $conn->prepare("
                INSERT INTO face_templates (employee_id, descriptor) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE descriptor = VALUES(descriptor)
            ");
            // Descriptor disimpan sebagai string koma-berasingan (pastikan lajur 'descriptor' adalah LONGTEXT)
            $stmt_upsert->bind_param("ss", $employee_id_save, $descriptor_string);

            if ($stmt_upsert->execute()) {
                $message = "Cap jari wajah pekerja **{$employee_id_save}** berjaya didaftarkan/dikemaskini!";
                $message_class = 'success';
            } else {
                // Sila lihat ralat penuh ini jika pendaftaran pertama masih gagal!
                $message = "Gagal menyimpan cap jari wajah: " . $conn->error;
                $message_class = 'error';
            }
            $stmt_upsert->close();
        } else {
            $message = "ID Pekerja tidak wujud dalam sistem.";
            $message_class = 'error';
        }
        $stmt_check->close();
    } else {
        $message = "Data ID atau Cap Jari Wajah hilang.";
        $message_class = 'error';
    }
}

// Fetch senarai pekerja untuk drop-down
$employees = [];
$sql_employees = "SELECT ac.employee_id, u.first_name, u.last_name 
                  FROM users u 
                  JOIN auth_credentials ac ON u.email = ac.email 
                  ORDER BY ac.employee_id";
$result_employees = $conn->query($sql_employees);

if ($result_employees->num_rows > 0) {
    while ($row = $result_employees->fetch_assoc()) {
        $employees[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Admin: Pendaftaran Wajah</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <script src="js/face-api.min.js"></script> 

    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f9; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        h2 { color: #0b1e5a; text-align: center; margin-bottom: 20px; }
        .controls, .camera-area { margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; }
        select, button { padding: 10px; border-radius: 5px; border: 1px solid #ccc; }
        button { background-color: #172c72; color: white; cursor: pointer; border: none; font-weight: 600; transition: background-color 0.3s; }
        button:hover { background-color: #0b1e5a; }
        .success { background-color: #d4edda; color: #155724; padding: 10px; border-radius: 8px; }
        .error { background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 8px; }
        #webcam-stream { border: 2px solid #ccc; border-radius: 8px; display: block; margin: 10px auto; transform: scaleX(-1); }
    </style>
</head>

<body>
    <div class="container">
        <h2>📷 Pendaftaran Wajah Rujukan (HR Admin)</h2>

        <?php if ($message): ?>
            <div class="message <?= $message_class; ?>"><?= $message; ?></div>
        <?php endif; ?>

        <div class="controls">
            <label for="employee-select">Pilih Pekerja:</label>
            <select id="employee-select">
                <option value="">-- Sila Pilih ID Pekerja --</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?= htmlspecialchars($emp['employee_id']); ?>">
                        <?= htmlspecialchars($emp['employee_id']) . " - " . htmlspecialchars($emp['first_name'] . " " . $emp['last_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="camera-area" style="text-align: center;">
            <p id="status-text" style="font-weight: 600; color: #e53935;">Pilih Pekerja untuk bermula.</p>
            <video id="webcam-stream" width="320" height="240" autoplay style="display: none;"></video>
            <canvas id="photo-canvas" width="320" height="240" style="display: none;"></canvas>
            <button id="capture-btn" disabled>Tangkap & Simpan Wajah</button>
        </div>

        <form id="save-form" method="POST" style="display: none;">
            <input type="hidden" name="action" value="save_descriptor">
            <input type="hidden" name="employee_id" id="form-employee-id">
            <input type="hidden" name="descriptor" id="form-descriptor"> 
        </form>
    </div>

    <script>
        (async function() {
            const employeeSelect = document.getElementById('employee-select');
            const statusText = document.getElementById('status-text');
            const webcamStream = document.getElementById('webcam-stream');
            const photoCanvas = document.getElementById('photo-canvas');
            const captureBtn = document.getElementById('capture-btn');
            const saveForm = document.getElementById('save-form');

            const formEmployeeId = document.getElementById('form-employee-id');
            const formDescriptor = document.getElementById('form-descriptor');

            let stream = null;
            let currentEmployeeId = null;
            let faceDetected = false;

            // Path model yang betul (mesti sama seperti attendance.php)
            const MODEL_BASE_URL = '/smart_hr/models'; 

            // Muatkan Model Face-API
            async function loadModels() {
                try {
                    statusText.textContent = "Memuatkan Model Pengecaman Wajah...";
                    
                    // Menggunakan TinyFaceDetectorOptions
                    await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_BASE_URL + '/tiny_face_detector');
                    await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_BASE_URL + '/face_landmark_68');
                    await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_BASE_URL + '/face_recognition');
                    
                    statusText.textContent = "Model Sedia. Sila pilih pekerja.";
                    statusText.style.color = "#2196F3";
                    return true;
                } catch (error) {
                    statusText.textContent = "❌ GAGAL memuatkan model. Semak konsol untuk ralat 404 Not Found.";
                    statusText.style.color = "#e53935";
                    console.error("Model Load Error:", error);
                    return false;
                }
            }

            // Event Listener untuk Pilihan Pekerja
            employeeSelect.addEventListener('change', function() {
                currentEmployeeId = employeeSelect.value;
                if (currentEmployeeId) {
                    startCamera();
                } else {
                    stopCamera();
                    statusText.textContent = "Sila Pilih ID Pekerja.";
                    statusText.style.color = "#e53935";
                    captureBtn.disabled = true;
                }
            });

            // Fungsi Kawalan Kamera
            async function startCamera() {
                if (stream) stopCamera();
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                    webcamStream.srcObject = stream;
                    webcamStream.style.display = 'block';
                    webcamStream.play();
                    statusText.textContent = `Kamera Aktif untuk ${currentEmployeeId}. Sila lihat kamera.`;
                    statusText.style.color = "#4CAF50";
                    webcamStream.addEventListener('playing', startFaceDetection, { once: true });
                } catch (error) {
                    statusText.textContent = "❌ Gagal akses kamera. Pastikan kebenaran diberikan.";
                    statusText.style.color = "#e53935";
                    captureBtn.disabled = true;
                }
            }

            function stopCamera() {
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    stream = null;
                }
                webcamStream.style.display = 'none';
                photoCanvas.style.display = 'none';
            }

            // Fungsi Pengesanan Wajah (Face Detection)
            async function startFaceDetection() {
                const intervalId = setInterval(async () => {
                    if (!stream) {
                        clearInterval(intervalId);
                        return;
                    }

                    // Guna TinyFaceDetectorOptions
                    const detections = await faceapi.detectSingleFace(webcamStream, new faceapi.TinyFaceDetectorOptions())
                        .withFaceLandmarks()
                        .withFaceDescriptor();

                    if (detections) {
                        faceDetected = true;
                        statusText.textContent = "✅ Wajah Dikesan! Sedia untuk Tangkap.";
                        statusText.style.color = "#4CAF50";
                        captureBtn.disabled = false;
                    } else {
                        faceDetected = false;
                        statusText.textContent = "⚠️ Wajah tidak dikesan. Sila pusatkan muka anda.";
                        statusText.style.color = "#ff9800";
                        captureBtn.disabled = true;
                    }
                }, 300); 
            }

            // 5. KRITIKAL FIX: Tangkap Wajah & Kira Descriptor (dengan cubaan ulangan)
            captureBtn.addEventListener('click', async function() {
                if (!faceDetected || !currentEmployeeId) {
                    alert("Sila tunggu sehingga wajah dikesan dan pastikan ID Pekerja dipilih.");
                    return;
                }

                statusText.textContent = "Mengira Cap Jari Wajah (Cuba 3 Kali)...";
                captureBtn.disabled = true;

                const context = photoCanvas.getContext('2d');
                photoCanvas.width = webcamStream.videoWidth || 320;
                photoCanvas.height = webcamStream.videoHeight || 240;
                
                let detections = null;
                const maxAttempts = 3;

                for (let i = 0; i < maxAttempts; i++) {
                    // Ambil bingkai semasa dari video ke kanvas
                    context.drawImage(webcamStream, 0, 0, photoCanvas.width, photoCanvas.height);
                    
                    // Tambah delay singkat untuk memastikan kanvas telah dikemas kini sebelum pengiraan descriptor
                    await new Promise(resolve => setTimeout(resolve, 50)); 

                    try {
                        detections = await faceapi.detectSingleFace(photoCanvas, new faceapi.TinyFaceDetectorOptions())
                            .withFaceLandmarks()
                            .withFaceDescriptor();

                        if (detections && detections.descriptor) {
                            // Berjaya menjana descriptor, keluar dari loop
                            break;
                        }
                        statusText.textContent = `Cubaan ${i + 1}/${maxAttempts} Gagal. Mencuba lagi...`;

                    } catch (error) {
                        console.error("Ralat Pengiraan Descriptor pada Cubaan:", i + 1, error);
                        // Teruskan ke cubaan seterusnya
                    }
                }
                
                // Hentikan kamera dan kemas kini UI selepas semua cubaan
                stopCamera();
                webcamStream.style.display = 'none';
                photoCanvas.style.display = 'block';

                if (detections && detections.descriptor) {
                    // BERJAYA: Hantar data ke PHP
                    
                    const descriptorArray = Array.from(detections.descriptor);
                    const descriptorCommaSeparated = descriptorArray.join(','); 
                    
                    // Isi borang dan hantar
                    formEmployeeId.value = currentEmployeeId;
                    formDescriptor.value = descriptorCommaSeparated;
                    saveForm.submit(); 

                    statusText.textContent = "Data dihantar ke pelayan. Sila tunggu.";

                } else {
                    // GAGAL SELEPAS SEMUA CUBAAN
                    statusText.textContent = "❌ GAGAL mengira cap jari wajah. Sila cuba Tangkap lagi di bawah pencahayaan yang lebih baik.";
                    statusText.style.color = "#e53935";
                    captureBtn.disabled = false;
                }
            });

            document.addEventListener('DOMContentLoaded', loadModels); 
        })(); 
    </script>
</body>

</html>