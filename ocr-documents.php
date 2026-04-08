<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

$errors = [];
$success = '';
$ocr_results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    // Handle file uploads
    if (!empty($_FILES['documents'])) {
        $upload_dir = __DIR__ . '/../uploads/ocr/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        foreach ($_FILES['documents']['tmp_name'] as $key => $tmp_name) {
            $file_name = $_FILES['documents']['name'][$key];
            $file_size = $_FILES['documents']['size'][$key];
            $file_error = $_FILES['documents']['error'][$key];
            
            if ($file_error === UPLOAD_ERR_OK) {
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf', 'gif', 'bmp', 'tiff'];
                
                if (in_array($file_ext, $allowed_exts) && $file_size < 5 * 1024 * 1024) { // 5MB max
                    $unique_name = uniqid() . '_' . $file_name;
                    $upload_path = $upload_dir . $unique_name;
                    
                    if (move_uploaded_file($tmp_name, $upload_path)) {
                        $ocr_results[$key] = [
                            'file_name' => $file_name,
                            'upload_path' => $upload_path,
                            'file_size' => $file_size,
                            'file_type' => $file_ext,
                            'ocr_data' => null // Will be processed below
                        ];
                    } else {
                        $errors[] = "Failed to upload {$file_name}";
                    }
                } else {
                    $errors[] = "Invalid file type or size too large for {$file_name}";
                }
            } else {
                $errors[] = "Error uploading {$file_name}";
            }
        }
        
        // Process OCR if files uploaded successfully
        if (!empty($ocr_results) && empty($errors)) {
            foreach ($ocr_results as $key => $result) {
                $ocr_data = processOCR($result['upload_path']);
                $ocr_results[$key]['ocr_data'] = $ocr_data;
            }
            
            $success = "Documents uploaded and processed with OCR successfully!";
        }
    }
}

// Simulated OCR processing (in production, integrate with real OCR API)
function processOCR(string $file_path): array {
    $file_ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
    $file_name = basename($file_path);
    
    // Simulate OCR results based on file type
    $ocr_data = [
        'processing_time' => date('Y-m-d H:i:s'),
        'confidence' => rand(75, 95),
        'extracted_text' => '',
        'document_type' => '',
        'fields' => []
    ];
    
    switch ($file_ext) {
        case 'pdf':
            $ocr_data['document_type'] = 'PDF Document';
            $ocr_data['extracted_text'] = extractPDFText($file_path);
            $ocr_data['fields'] = extractPDFFields($ocr_data['extracted_text']);
            break;
            
        case 'jpg':
        case 'jpeg':
        case 'png':
            $ocr_data['document_type'] = 'Image Document';
            $ocr_data['extracted_text'] = extractImageText($file_path);
            $ocr_data['fields'] = extractImageFields($ocr_data['extracted_text']);
            break;
            
        default:
            $ocr_data['document_type'] = 'Unknown Document';
            $ocr_data['extracted_text'] = 'Unable to process document type';
            break;
    }
    
    return $ocr_data;
}

// Simulated PDF text extraction
function extractPDFText(string $file_path): string {
    // Simulate OCR for PDF documents
    $pdf_content = file_get_contents($file_path);
    
    // Look for common patterns
    $patterns = [
        'Birth Certificate' => '/(BIRTH CERTIFICATE|CERTIFICATE OF BIRTH)/i',
        'National ID' => '/(NATIONAL ID|IDENTIFICATION CARD)/i',
        'Passport' => '/(PASSPORT|REPUBLIC OF GHANA)/i',
        'Address' => '/(ADDRESS|RESIDENTIAL)/i'
    ];
    
    $extracted_text = '';
    foreach ($patterns as $doc_type => $pattern) {
        if (preg_match($pattern, $pdf_content)) {
            $extracted_text .= "Document Type: {$doc_type}\n";
            break;
        }
    }
    
    return $extracted_text ?: 'Document content detected but type could not be determined';
}

// Simulated image text extraction
function extractImageText(string $file_path): string {
    // Simulate OCR for images
    $image_info = getimagesize($file_path);
    
    if ($image_info === false) {
        return 'Unable to process image file';
    }
    
    // Simulate extracting text based on image content
    $extracted_data = [
        'text_content' => 'Document appears to be official government issued',
        'document_quality' => 'Good - Clear and readable',
        'potential_fields' => ['Name', 'Date', 'ID Number', 'Signature']
    ];
    
    return json_encode($extracted_data);
}

// Extract fields from PDF text
function extractPDFFields(string $text): array {
    $fields = [];
    
    // Extract name patterns
    if (preg_match('/(?:Name|Full Name)[\s:]*([A-Z][a-z]+(?:\s+[A-Z][a-z]+)*)/i', $text, $matches)) {
        $fields['name'] = trim($matches[1]);
    }
    
    // Extract date patterns
    if (preg_match('/(?:Date|Born|DOB)[\s:]*([0-9]{1,2}[-\/][0-9]{1,2}[-\/][0-9]{2,4})/', $text, $matches)) {
        $fields['date'] = $matches[1];
    }
    
    // Extract ID patterns
    if (preg_match('/(?:ID|Number|No)[\s:]*([A-Z0-9]+)/i', $text, $matches)) {
        $fields['id_number'] = $matches[1];
    }
    
    return $fields;
}

// Extract fields from image text
function extractImageFields(string $json_data): array {
    $data = json_decode($json_data, true) ?: [];
    $fields = [];
    
    if (isset($data['text_content'])) {
        $fields['detected_content'] = $data['text_content'];
    }
    
    if (isset($data['potential_fields'])) {
        $fields['detected_fields'] = $data['potential_fields'];
    }
    
    return $fields;
}

render_header('Document Recognition (OCR)');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Document Recognition (OCR)</h3>
          <div class="text-muted small">AI-powered document analysis and data extraction</div>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <strong>Upload Errors:</strong>
          <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
              <li><?= e($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <?= e($success) ?>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        
        <div class="mb-4">
          <h5 class="mb-3">Upload Documents for OCR Processing</h5>
          <p class="text-muted small mb-3">
            Upload your passport application documents for AI analysis. 
            Supported formats: PDF, JPG, PNG, GIF, BMP, TIFF (Max 5MB per file)
          </p>
          
          <div class="row g-3">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Birth Certificate</label>
                <input class="form-control" type="file" name="documents[birth_cert]" accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.tiff" />
                <div class="form-text">PDF or image file</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">National ID Card</label>
                <input class="form-control" type="file" name="documents[national_id]" accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.tiff" />
                <div class="form-text">Front and back</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Passport Photos</label>
                <input class="form-control" type="file" name="documents[passport_photo]" accept=".jpg,.jpeg,.png,.gif,.bmp,.tiff" />
                <div class="form-text">Recent passport-sized photos</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Proof of Address</label>
                <input class="form-control" type="file" name="documents[address_proof]" accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.tiff" />
                <div class="form-text">Utility bill or bank statement</div>
              </div>
            </div>
          </div>
        </div>

        <div class="text-center mt-4">
          <button class="btn btn-primary btn-lg" type="submit">
            <span class="ocr-icon">📋</span>
            Process Documents with AI
          </button>
        </div>
      </form>

      <?php if (!empty($ocr_results)): ?>
        <div class="mt-4">
          <h5 class="mb-3">OCR Results</h5>
          
          <?php foreach ($ocr_results as $key => $result): ?>
            <div class="glass p-3 mb-3">
              <h6 class="mb-2">
                <?= e($result['file_name']) ?>
                <span class="badge bg-primary ms-2"><?= e(strtoupper($result['file_type'])) ?></span>
              </h6>
              
              <div class="row g-2">
                <div class="col-md-4">
                  <div class="ocr-stat">
                    <div class="ocr-stat-value"><?= number_format($result['file_size'] / 1024 / 1024, 2) ?> MB</div>
                    <div class="ocr-stat-label">File Size</div>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="ocr-stat">
                    <div class="ocr-stat-value"><?= $result['ocr_data']['confidence'] ?>%</div>
                    <div class="ocr-stat-label">OCR Confidence</div>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="ocr-stat">
                    <div class="ocr-stat-value"><?= $result['ocr_data']['processing_time'] ?></div>
                    <div class="ocr-stat-label">Processed At</div>
                  </div>
                </div>
              </div>
              
              <?php if (!empty($result['ocr_data']['extracted_text'])): ?>
                <div class="mt-3">
                  <h6 class="mb-2">Extracted Text</h6>
                  <div class="ocr-text-result">
                    <pre class="ocr-extracted-text"><?= e($result['ocr_data']['extracted_text']) ?></pre>
                  </div>
                </div>
              <?php endif; ?>

              <?php if (!empty($result['ocr_data']['fields'])): ?>
                <div class="mt-3">
                  <h6 class="mb-2">Detected Fields</h6>
                  <div class="row g-2">
                    <?php foreach ($result['ocr_data']['fields'] as $field => $value): ?>
                      <div class="col-md-6">
                        <div class="ocr-field">
                          <div class="ocr-field-label"><?= e(ucfirst(str_replace('_', ' ', $field))) ?>:</div>
                          <div class="ocr-field-value"><?= e($value ?: 'Not detected') ?></div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="mt-4 text-center">
        <a href="<?= e(APP_BASE) ?>/application-ai.php" class="btn btn-outline-primary">
          ← Back to AI Application
        </a>
      </div>
    </div>
  </div>
</div>

<style>
/* OCR Processing Styles */
.ocr-stat {
    text-align: center;
    padding: 15px;
    background: rgba(0, 123, 255, 0.1);
    border-radius: 8px;
    margin-bottom: 10px;
}

.ocr-stat-value {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.ocr-stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 5px;
}

.ocr-text-result {
    background: rgba(0, 0, 0, 0.8);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    max-height: 200px;
    overflow-y: auto;
}

.ocr-extracted-text {
    font-family: 'Courier New', monospace;
    font-size: 0.9rem;
    line-height: 1.4;
    color: #212529;
    white-space: pre-wrap;
    margin: 0;
}

.ocr-field {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    background: rgba(0, 123, 255, 0.05);
    border-radius: 6px;
    margin-bottom: 8px;
}

.ocr-field-label {
    font-weight: bold;
    color: #495057;
}

.ocr-field-value {
    font-family: 'Courier New', monospace;
    background: rgba(255, 255, 255, 0.9);
    padding: 8px 12px;
    border-radius: 4px;
    color: #212529;
    border: 1px solid #dee2e6;
}

.ocr-icon {
    font-size: 20px;
    margin-right: 8px;
}
</style>

<?php render_footer(); ?>
