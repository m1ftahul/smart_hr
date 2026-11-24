<?php
// =================================================================
// 1. PHP: GET FACE DESCRIPTORS FROM DATABASE
// =================================================================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "smart_hr"; 
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database Connection Error: " . $conn->connect_error);
}

// Get face descriptors from face_templates table
$sql = "SELECT employee_id, descriptor FROM face_templates WHERE descriptor IS NOT NULL";
$result = $conn->query($sql);

$registered_descriptors = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $registered_descriptors[] = [
            'employee_id' => $row["employee_id"],
            'descriptor_json' => $row["descriptor"]
        ];
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Sistem Kehadiran Pengecaman Wajah</title>
    <script src="js/face-api.min.js"></script>
    <style>
   body {
    font-family: 'Poppins', sans-serif;
    text-align: center;
    margin-top: 0;
    background-color: transparent; /* biar dashboard control background */
}

/* Kotak scanner ikut style beige app */
.container {
    max-width: 90%;
    margin: 0 auto 20px auto;
    background: #d1c8b9; /* Beige sama macam dashboard */
    padding: 25px;
    border-radius: 20px;
    box-shadow: 0 8px 15px rgba(0,0,0,0.15);
    border: 2px solid #c6bdaa; /* border lembut */
}



        #video-container {
            position: relative;
            width: 100%;
            max-width: 450px;
            margin: 20px auto;
        }

        #webcam-stream {
            width: 100%;
            height: auto;
            border-radius: 4px;
        }

        canvas {
            position: absolute;
            top: 0;
            left: 0;
        }

        #status-text {
            padding: 10px;
            border-radius: 4px;
            margin-top: 20px;
            font-weight: bold;
        }

        .status-loading {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        .status-error {
            background-color: #ffebee;
            color: #d32f2f;
        }

        .status-success {
            background-color: #e8f5e9;
            color: #388e3c;
        }
    </style>
</head>

<body>

    <div class="container"> 
    <h2>👤 Attendance System (IN / OUT)</h2>

    <div id="status-text" class="status-loading">
        Loading face model and employee data...
    </div>

        <div id="video-container">
            <video id="webcam-stream" autoplay muted></video>
        </div>
    </div>
    <div id="reasonPrompt" style="display:none; max-width: 450px; margin: 20px auto; background: #fff; padding: 15px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
    <h4>Sila Masukkan Alasan</h4>
    <p id="reasonTypeText" style="font-weight: bold;"></p>
    <input type="hidden" id="reasonType" value="">
    <input type="hidden" id="reasonEmployeeId" value="">
    <textarea id="reasonInput" rows="3" placeholder="Nyatakan sebab anda di sini..."></textarea>
    <button type="button" id="submitReasonBtn" style="margin-top: 10px; padding: 10px; background-color: #5cb85c; color: white; border: none; border-radius: 5px; cursor: pointer;">Hantar Alasan</button>
    <div id="reasonMessage" style="margin-top: 5px;"></div>
</div>
    

<script>
// ====================== 2. CONSTANTS & INITIALIZATION ======================
const MODEL_BASE_URL = '/smart_hr/models';
const THRESHOLD = 0.6;

const webcamStream = document.getElementById('webcam-stream');
const statusText = document.getElementById('status-text');

// [TAMBAHAN BARU] Dapatkan elemen alasan
const reasonPrompt = document.getElementById('reasonPrompt');
const submitReasonBtn = document.getElementById('submitReasonBtn');
const reasonMessage = document.getElementById('reasonMessage');
const reasonInput = document.getElementById('reasonInput');
const reasonTypeHidden = document.getElementById('reasonType');
const reasonTypeText = document.getElementById('reasonTypeText');
const reasonEmployeeIdHidden = document.getElementById('reasonEmployeeId');

let FACE_MATCHER = null;
let stream = null;
let isRecording = false; 

// Get descriptor data from PHP
const PHP_DESCRIPTORS_RAW = <?php echo json_encode($registered_descriptors); ?>;

// ====================== 3. PARSE DESCRIPTORS ======================
// ... (Logik Parse Descriptors Kekal Sama) ...
const REGISTERED_DESCRIPTORS = PHP_DESCRIPTORS_RAW.map(data => {
    const descriptorArray = data.descriptor_json.split(',').map(val => parseFloat(val));

    if (descriptorArray.length !== 128) {
        console.error(`Descriptor error for ${data.employee_id}: Expected 128 values, got ${descriptorArray.length}`);
        return null;
    }

    return new faceapi.LabeledFaceDescriptors(
        data.employee_id,
        [new Float32Array(descriptorArray)]
    );
}).filter(d => d !== null);

if (REGISTERED_DESCRIPTORS.length === 0) {
    statusText.textContent = "❌ CRITICAL ERROR: No face data found! Please register employees.";
    statusText.className = 'status-error';
} else {
    FACE_MATCHER = new faceapi.FaceMatcher(REGISTERED_DESCRIPTORS, THRESHOLD);
}

// ====================== 4. LOAD MODELS & CAMERA ======================
// ... (Fungsi loadModels dan startCamera Kekal Sama) ...
async function loadModels() {
    if (!FACE_MATCHER) return;

    try {
        statusText.textContent = "Loading face recognition model...";
        statusText.className = 'status-loading';

        await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_BASE_URL + '/tiny_face_detector');
        await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_BASE_URL + '/face_landmark_68');
        // KESILAPAN TAIP DIBETULKAN DI SINI:
        await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_BASE_URL + '/face_recognition'); 

        statusText.textContent = "Model loaded. Starting camera...";
        startCamera();

    } catch (error) {
        statusText.textContent = "❌ Failed to load face model. Check 'models' folder.";
        statusText.className = 'status-error';
        console.error("Model Load Error:", error);
    }
}
async function startCamera() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }});
        webcamStream.srcObject = stream;
        webcamStream.addEventListener('loadedmetadata', startRecognition);
    } catch (error) {
        statusText.textContent = "❌ Camera access denied. Please allow camera.";
        statusText.className = 'status-error';
    }
}


// ====================== 5. REAL-TIME FACE SCAN ======================
// ... (Fungsi startRecognition Kekal Sama, tetapi kita ubah *panggilan* recordAttendance) ...
async function startRecognition() {
    // ... (Kod untuk setup canvas, displaySize, dan setInterval kekal sama) ...
    const canvas = faceapi.createCanvasFromMedia(webcamStream);
    document.getElementById('video-container').append(canvas);

    const displaySize = {
        width: webcamStream.offsetWidth,
        height: webcamStream.offsetHeight
    };
    faceapi.matchDimensions(canvas, displaySize);

    setInterval(async () => {
        if (!FACE_MATCHER || isRecording) return;

        const detection = await faceapi.detectSingleFace(webcamStream, new faceapi.TinyFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptor();

        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);

        if (detection) {
            const resized = faceapi.resizeResults(detection, displaySize);
            const bestMatch = FACE_MATCHER.findBestMatch(resized.descriptor);

            const distance = Math.round(bestMatch.distance * 100);
            const resultText = bestMatch.distance < THRESHOLD ?
                `${bestMatch.label} (${distance}%)` :
                `Unknown Face`;

            new faceapi.draw.DrawBox(resized.detection.box, {
                label: resultText,
                boxColor: bestMatch.distance < THRESHOLD ? '#388e3c' : '#d32f2f'
            }).draw(canvas);

            if (bestMatch.distance < THRESHOLD) {
                statusText.textContent = `✅ Welcome, ${bestMatch.label}! Recording attendance...`;
                statusText.className = 'status-success';

                isRecording = true;
                await recordAttendance(bestMatch.label); // Panggil fungsi yang diubah
            } else {
                statusText.textContent = "⚠️ Face not recognized. Try again.";
                statusText.className = 'status-error';
            }

        } else {
            statusText.textContent = "Scanning face... Please look at the camera.";
            statusText.className = 'status-loading';
        }
    }, 300);
}


// ====================== 6. SEND DATA TO BACKEND (DIUBAH) ======================
async function recordAttendance(employeeId) {
    let latitude = null;
    let longitude = null;

    try {
        const position = await new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, {
                timeout: 5000, enableHighAccuracy: true
            });
        });
        latitude = position.coords.latitude;
        longitude = position.coords.longitude;
    } catch {}

    const formData = new FormData();
    formData.append('employee_id', employeeId);
    formData.append('latitude', latitude);
    formData.append('longitude', longitude);

    try {
        const response = await fetch('record_attendance.php', { method: 'POST', body: formData });
        const result = await response.json();

        if (result.status === 'success') {
            statusText.textContent = `✅ Attendance Recorded: ${result.message}`;
            statusText.className = 'status-success';
            
            // [LOGIK BARU] Semak jika alasan diperlukan
            if (result.late || result.early_out) {
                const type = result.late ? 'late' : 'early_out';
                const actionText = result.late ? 'LEWAT CHECK-IN' : 'KELUAR AWAL';
                
                reasonTypeText.innerHTML = `Anda didapati **${actionText}**. Sila berikan alasan.`;
                reasonTypeHidden.value = type;
                reasonEmployeeIdHidden.value = employeeId;
                reasonPrompt.style.display = 'block'; // Paparkan borang alasan
            } else {
                // Jika tiada alasan diperlukan, tamatkan rekoding
                setTimeout(() => {
                    isRecording = false;
                    statusText.textContent = "Ready for next scan.";
                }, 5000);
            }
            
        } else {
            statusText.textContent = `⚠️ Backend Error: ${result.message}`;
            statusText.className = 'status-error';
            
            // Tamatkan rekoding walaupun terdapat ralat backend
            setTimeout(() => {
                isRecording = false;
                statusText.textContent = "Ready for next scan.";
            }, 5000);
        }

    } catch {
        statusText.textContent = '❌ Network Error while recording attendance.';
        statusText.className = 'status-error';
        setTimeout(() => { isRecording = false; statusText.textContent = "Ready for next scan."; }, 5000);
    }
    // NOTA: isRecording tidak direset di finally jika borang alasan dipaparkan.
}

// ====================== 7. SUBMIT REASON (FUNGSI BARU) ======================
submitReasonBtn.addEventListener('click', async () => {
    const reason = reasonInput.value.trim();
    const type = reasonTypeHidden.value;
    const employeeId = reasonEmployeeIdHidden.value;
    
    if (!reason) {
        reasonMessage.textContent = 'Sila masukkan alasan anda.';
        return;
    }

    reasonMessage.textContent = 'Menghantar alasan... ⏳';
    
    const reasonFormData = new FormData();
    reasonFormData.append('employee_id', employeeId);
    reasonFormData.append('reason', reason);
    reasonFormData.append('type', type); 

    try {
        const response = await fetch('record_reason.php', {
            method: 'POST',
            body: reasonFormData
        });
        const data = await response.json();
        
        if (data.status === 'success') {
            reasonMessage.innerHTML = `✅ ${data.message}`;
            reasonPrompt.style.display = 'none';
            // Selepas alasan direkod, tamatkan rekoding
            statusText.textContent = "Alasan direkod. Ready for next scan.";
            setTimeout(() => { isRecording = false; statusText.textContent = "Ready for next scan."; }, 5000);
        } else {
            reasonMessage.innerHTML = `❌ Gagal merekod alasan: ${data.message}`;
        }
        
    } catch (error) {
        reasonMessage.innerHTML = `❌ Ralat Sambungan Alasan.`;
        console.error("Reason submission error:", error);
    }
});

document.addEventListener('DOMContentLoaded', loadModels);
</script>

</body>
</html>