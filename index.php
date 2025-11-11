<?php
// =============================
// Light Controller Template
// =============================
// Replace "example-ip" entries with your own display addresses when deploying.

$config = [
  "controller_ip" => "example-ip",
  "displays" => [
    "example-ip" => "Left Display",
    "example-ip" => "Middle Display",
    "example-ip" => "Right Display",
    "example-ip" => "Indoor Display"
  ]
];

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

// Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fileToUpload'])) {
  $targetFile = $uploadDir . basename($_FILES['fileToUpload']['name']);
  if (move_uploaded_file($_FILES['fileToUpload']['tmp_name'], $targetFile)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'filename' => basename($_FILES['fileToUpload']['name'])]);
  } else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false]);
  }
  exit;
}

// Save Metadata
if (isset($_POST['action']) && $_POST['action'] === 'saveMeta') {
  $file = basename($_POST['file']);
  $type = $_POST['type'];
  $metaPath = $uploadDir . $file . '.meta';
  file_put_contents($metaPath, $type);
  echo json_encode(['success' => true]);
  exit;
}

// Delete
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
  $file = basename($_POST['file']);
  $path = realpath($uploadDir . $file);
  $meta = $path . '.meta';
  if ($path && strpos($path, realpath($uploadDir)) === 0 && file_exists($path)) {
    unlink($path);
    if (file_exists($meta)) unlink($meta);
    echo json_encode(['success' => true]);
  } else {
    http_response_code(404);
    echo json_encode(['success' => false]);
  }
  exit;
}

// Play
if (isset($_POST['action']) && $_POST['action'] === 'play') {
  $requested = basename($_POST['file']);
  $fullPath  = realpath($uploadDir . $requested);
  if ($fullPath && strpos($fullPath, realpath($uploadDir)) === 0 && file_exists($fullPath)) {
    // Replace this command path with your local helper scripts when deploying
    $fileArg = escapeshellarg($fullPath);
    $targets = array_map('escapeshellarg', explode(',', $_POST['targets']));
    $cmd = "/usr/local/bin/http-parallel-play.sh $fileArg " . implode(' ', $targets) . " 2>&1";
    shell_exec($cmd);
    echo json_encode(['status' => 'ok', 'played' => $requested]);
  } else {
    http_response_code(404);
    echo json_encode(['status' => 'error']);
  }
  exit;
}

// Stop
if (isset($_POST['action']) && $_POST['action'] === 'stop') {
  $targets = array_map('escapeshellarg', explode(',', $_POST['targets']));
  $cmd = "/usr/local/bin/http-parallel-stop.sh " . implode(' ', $targets) . " 2>&1";
  shell_exec($cmd);
  echo json_encode(['status' => 'ok']);
  exit;
}

// Load Files
$files = array_values(array_filter(array_diff(scandir($uploadDir), ['.', '..', '.thumbs', '.processed']), fn($f) => !is_dir($uploadDir . $f) && !str_ends_with($f, '.meta')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Light Controller Template</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:'Inter','Helvetica Neue',sans-serif;background:radial-gradient(circle at top,#0e141b 0%,#0a0e12 100%);color:#e6edf3;margin:0;padding:0;}
.container{max-width:420px;margin:0 auto;padding:20px;text-align:center;}
.card{background:rgba(22,27,34,0.95);padding:18px;border-radius:16px;margin-bottom:20px;box-shadow:0 2px 8px rgba(0,0,0,0.4);}
h1{margin-bottom:10px;}h3{margin-top:0;}
button{position:relative;width:48%;background:#2389ff;color:#fff;padding:14px;margin:6px 1%;border:none;border-radius:10px;font-size:16px;font-weight:500;cursor:pointer;transition:all 0.2s ease;}
button.play-btn{background:#2ebd60;}button.stop-btn{background:#e05353;}
button:hover{filter:brightness(1.08);}
.display-layout{display:flex;flex-direction:column;align-items:center;gap:12px;}
.display-row{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;}
.display-box{background:#1c2229;border-radius:12px;padding:12px 10px;flex:1;min-width:90px;max-width:110px;transition:0.2s;}
.display-box:hover{background:#242b33;box-shadow:0 0 6px #2389ff40;}
.display-box label{display:flex;flex-direction:column;align-items:center;justify-content:center;cursor:pointer;font-size:15px;gap:4px;}
.indoor-row{display:flex;justify-content:center;}
.indoor-box{background:#1c2229;padding:12px 10px;border-radius:12px;width:60%;transition:0.2s;}
.indoor-box:hover{background:#242b33;box-shadow:0 0 6px #2389ff40;}
input[type=checkbox]{appearance:none;width:26px;height:26px;border:2px solid #2389ff;border-radius:6px;background:#141a21;margin-bottom:8px;transition:0.25s;position:relative;}
input[type=checkbox]:checked{background:#2389ff;box-shadow:0 0 6px #2389ff80;}
input[type=checkbox]:checked::after{content:'';position:absolute;top:5px;left:8px;width:6px;height:12px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg);}
#statusBanner{position:fixed;bottom:-60px;left:50%;transform:translateX(-50%);width:90%;max-width:420px;text-align:center;padding:12px;border-radius:12px;color:#fff;font-weight:500;transition:bottom 0.5s ease-in-out;z-index:2000;}
#statusBanner.show{bottom:15px;}#statusBanner.playing{background:#2ebd60;}#statusBanner.stopped{background:#e05353;}#statusBanner.notice{background:#2389ff;}#statusBanner.deleted{background:#e05353;}
.file-item video,.file-item img{width:100%;height:100px;object-fit:cover;border-radius:10px;}
.file-item{border-radius:12px;overflow:hidden;background:#21262d;cursor:pointer;transition:transform 0.15s,box-shadow 0.15s;}
.file-item:hover{transform:scale(1.04);box-shadow:0 0 10px #2389ff80;}
#libraryModal,#typeModal,#previewModal{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.85);display:none;align-items:center;justify-content:center;z-index:3000;}
.library-content,.modal-box{background:rgba(22,27,34,0.95);padding:25px;border-radius:16px;text-align:center;width:90%;max-width:340px;box-shadow:0 0 10px rgba(0,0,0,0.6);}
.modal-box button{width:45%;margin:10px 2%;font-size:17px;}
.file-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:12px;}
.preview-content video,.preview-content img{max-width:100%;max-height:60vh;border-radius:10px;}
</style>
</head>
<body>
<div class="container">
  <h1>Light Controller Template</h1>

  <div class="card">
    <h3>Select Displays</h3>
    <div class="display-layout">
      <div class="display-row">
        <div class="display-box"><label><input type="checkbox" value="example-ip" name="targets[]">Left</label></div>
        <div class="display-box"><label><input type="checkbox" value="example-ip" name="targets[]">Middle</label></div>
        <div class="display-box"><label><input type="checkbox" value="example-ip" name="targets[]">Right</label></div>
      </div>
      <div class="indoor-row">
        <div class="indoor-box"><label><input type="checkbox" value="example-ip" name="targets[]">Indoor</label></div>
      </div>
    </div>
  </div>

  <div class="card">
    <input type="file" id="uploadInput" style="display:none;">
    <button onclick="document.getElementById('uploadInput').click()" style="width:100%;">Upload</button>
    <div style="display:flex;justify-content:space-between;margin-top:8px;">
      <button id="openOutdoorLibrary" style="width:48%;background:#2389ff;">Outdoor Library</button>
      <button id="openIndoorLibrary" style="width:48%;background:#2ebd60;">Indoor Library</button>
    </div>
  </div>

  <div class="card">
    <button class="play-btn" onclick="playSelected()">Play</button>
    <button class="stop-btn" onclick="stopAll()">Stop</button>
  </div>
</div>

<!-- Status Banner -->
<div id="statusBanner"></div>

<!-- Library Modal -->
<div id="libraryModal"><div class="library-content"><h3>Library</h3><div class="file-grid" id="fileGrid"></div><button class="stop-btn" style="width:100%;margin-top:15px;" onclick="closeLibrary()">Close</button></div></div>

<!-- Upload Type Modal -->
<div id="typeModal"><div class="modal-box"><h3>Select display type for this file:</h3><div style="margin-top:15px;"><button class="play-btn" onclick="setFileType('indoor')">Indoor</button><button class="btn" style="background:#2389ff;" onclick="setFileType('outdoor')">Outdoor</button></div></div></div>

<!-- Preview Modal -->
<div id="previewModal"><div class="modal-box preview-content"><div id="previewContainer"></div><div style="margin-top:15px;"><button class="play-btn" onclick="confirmPlay()">Play This</button><button class="stop-btn" onclick="deleteSelected()">Delete</button></div><button class="stop-btn" style="width:100%;margin-top:12px;" onclick="closePreview()">Close</button></div></div>

<script>
// Simplified JavaScript for template
let selectedFile=null,selectedVideo=false,pendingFile=null;
const statusBanner=document.getElementById('statusBanner');
function showBanner(msg,type){statusBanner.textContent=msg;statusBanner.className=type+' show';setTimeout(()=>statusBanner.classList.remove('show'),3000);}
function closeLibrary(){document.getElementById('libraryModal').style.display='none';}
function closePreview(){document.getElementById('previewModal').style.display='none';}
</script>
</body>
</html>
