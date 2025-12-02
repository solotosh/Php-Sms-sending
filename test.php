<?php
// sms_corrected.php - CORRECTED VERSION BASED ON DOCUMENTATION

// Enable errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// API Configuration
$apiKey = "BDUri09vWFtPh7ob3QLCZqyz1k6jEcHIG5SJKM2aAunO84mlNeVTpdxgRXYfsw";
$senderId = "SOWING RTTC";
$serviceId = 0;

// API Endpoints
$singleSmsUrl = "https://smsportal.dapintechnologies.com/sms/v3/sendsms";
$multipleSmsUrl = "https://smsportal.dapintechnologies.com/sms/v3/sendmultiple";
$profileUrl = "https://smsportal.dapintechnologies.com/sms/v3/profile";

// Initialize variables
$successMessage = "";
$errorMessage = "";
$balanceInfo = null;

// Function to format phone number
function formatPhoneNumber($phoneNumber) {
    $number = preg_replace('/[^0-9]/', '', $phoneNumber);
    if (strlen($number) == 10 && substr($number, 0, 1) === '0') {
        $number = '254' . substr($number, 1);
    }
    return $number;
}

// Function to send API request with debugging
function sendApiRequest($url, $payload, $testName = '') {
    echo "<div style='background: #f0f0f0; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h4>🔍 $testName Debug Info:</h4>";
    
    // Show payload
    echo "<p><strong>URL:</strong> $url</p>";
    echo "<p><strong>Payload:</strong></p>";
    echo "<pre>" . htmlspecialchars(json_encode($payload, JSON_PRETTY_PRINT)) . "</pre>";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
    if ($curlError) {
        echo "<p><strong>cURL Error:</strong> $curlError</p>";
    }
    echo "<p><strong>Response:</strong></p>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    
    $responseData = json_decode($response, true);
    if ($responseData) {
        echo "<p><strong>Parsed Response:</strong></p>";
        echo "<pre>";
        print_r($responseData);
        echo "</pre>";
    }
    echo "</div>";
    
    return [
        'http_code' => $httpCode,
        'response' => $response,
        'curl_error' => $curlError
    ];
}

// Function to get profile info
function getProfileInfo($apiKey) {
    global $profileUrl;
    
    $payload = [
        'api_key' => $apiKey
    ];
    
    $result = sendApiRequest($profileUrl, $payload, "Profile Check");
    
    if ($result['http_code'] == 200) {
        $data = json_decode($result['response'], true);
        if ($data && isset($data[0]['status_code']) && $data[0]['status_code'] == '1000') {
            return $data[0];
        }
    }
    
    return null;
}

// TEST DIFFERENT PAYLOAD FORMATS
function testAllFormats() {
    global $apiKey, $serviceId, $senderId, $singleSmsUrl, $multipleSmsUrl;
    
    $testNumber = "0725547867";
    $formattedNumber = formatPhoneNumber($testNumber);
    $message = "Test message from SOWING RTTC";
    
    echo "<h2>🧪 Testing Different Payload Formats</h2>";
    
    // Test 1: Exact format from documentation
    $payload1 = [
        'api_key' => $apiKey,
        'service_id' => (int)$serviceId,
        'mobile' => $formattedNumber,
        'response_type' => 'json',
        'shortcode' => $senderId,
        'message' => $message
    ];
    
    sendApiRequest($singleSmsUrl, $payload1, "Test 1: Exact Documentation Format");
    
    // Test 2: With service_id as string
    $payload2 = [
        'api_key' => $apiKey,
        'service_id' => (string)$serviceId,
        'mobile' => $formattedNumber,
        'response_type' => 'json',
        'shortcode' => $senderId,
        'message' => $message
    ];
    
    sendApiRequest($singleSmsUrl, $payload2, "Test 2: service_id as String");
    
    // Test 3: Without response_type
    $payload3 = [
        'api_key' => $apiKey,
        'service_id' => $serviceId,
        'mobile' => $formattedNumber,
        'shortcode' => $senderId,
        'message' => $message
    ];
    
    sendApiRequest($singleSmsUrl, $payload3, "Test 3: Without response_type");
    
    // Test 4: Try multiple SMS endpoint
    $payload4 = [
        'api_key' => $apiKey,
        'serviceId' => (string)$serviceId,
        'from' => $senderId,
        'messages' => [
            [
                'mobile' => $formattedNumber,
                'message' => $message,
                'client_ref' => time()
            ]
        ]
    ];
    
    sendApiRequest($multipleSmsUrl, $payload4, "Test 4: Multiple SMS Endpoint");
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['test_formats'])) {
        // Run format tests
        $runTests = true;
    } elseif (isset($_POST['send_sms'])) {
        // Send SMS with user-selected format
        $phoneNumber = $_POST['phone_number'] ?? '';
        $message = $_POST['message'] ?? '';
        $formatType = $_POST['format_type'] ?? 'doc_format';
        
        if (empty($phoneNumber) || empty($message)) {
            $errorMessage = "Please provide both phone number and message.";
        } else {
            $formattedNumber = formatPhoneNumber($phoneNumber);
            
            switch($formatType) {
                case 'doc_format':
                    // Exact format from documentation
                    $payload = [
                        'api_key' => $apiKey,
                        'service_id' => (int)$serviceId,
                        'mobile' => $formattedNumber,
                        'response_type' => 'json',
                        'shortcode' => $senderId,
                        'message' => $message
                    ];
                    break;
                    
                case 'string_service_id':
                    // With service_id as string
                    $payload = [
                        'api_key' => $apiKey,
                        'service_id' => (string)$serviceId,
                        'mobile' => $formattedNumber,
                        'response_type' => 'json',
                        'shortcode' => $senderId,
                        'message' => $message
                    ];
                    break;
                    
                case 'no_response_type':
                    // Without response_type
                    $payload = [
                        'api_key' => $apiKey,
                        'service_id' => $serviceId,
                        'mobile' => $formattedNumber,
                        'shortcode' => $senderId,
                        'message' => $message
                    ];
                    break;
            }
            
            $result = sendApiRequest($singleSmsUrl, $payload, "Send SMS Test");
            
            if ($result['http_code'] == 200) {
                $responseData = json_decode($result['response'], true);
                if ($responseData && isset($responseData[0]['status_code']) && $responseData[0]['status_code'] == '1000') {
                    $successMessage = "✅ SMS sent successfully!";
                } else {
                    $errorMessage = "Failed: " . ($responseData[0]['status_desc'] ?? 'Unknown error');
                }
            }
        }
    } elseif (isset($_POST['check_profile'])) {
        // Check profile
        $profileInfo = getProfileInfo($apiKey);
        if ($profileInfo) {
            $successMessage = "✅ Profile loaded successfully!";
        } else {
            $errorMessage = "Failed to load profile";
        }
    }
}

// Load profile on initial load
if (empty($_POST)) {
    $profileInfo = getProfileInfo($apiKey);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS API Testing - SOWING RTTC</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .form-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, textarea, select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        textarea {
            height: 100px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        button:hover {
            background: #0056b3;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-info {
            background: #17a2b8;
        }
        .message {
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info-box {
            background: #e8f4fc;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .debug-info {
            background: #2c3e50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            overflow-x: auto;
        }
        pre {
            white-space: pre-wrap;
            word-wrap: break-word;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📱 SMS API Testing - SOWING RTTC</h1>
        
        <?php if ($successMessage): ?>
        <div class="message success">
            <?php echo $successMessage; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
        <div class="message error">
            <?php echo $errorMessage; ?>
        </div>
        <?php endif; ?>
        
        <div class="info-box">
            <h3>📋 Configuration</h3>
            <p><strong>API Key:</strong> <?php echo substr($apiKey, 0, 15) . '...' . substr($apiKey, -15); ?></p>
            <p><strong>Sender ID:</strong> <?php echo $senderId; ?></p>
            <p><strong>Service ID:</strong> <?php echo $serviceId; ?></p>
        </div>
        
        <form method="POST">
            <div class="form-section">
                <h3>🧪 Test Different Formats</h3>
                <p>Click to test all different payload formats to find which one works:</p>
                <button type="submit" name="test_formats" class="btn-info">Run Format Tests</button>
            </div>
        </form>
        
        <form method="POST">
            <div class="form-section">
                <h3>📤 Send Test SMS</h3>
                
                <div class="form-group">
                    <label for="phone_number">Phone Number:</label>
                    <input type="text" 
                           id="phone_number" 
                           name="phone_number" 
                           value="0725547867"
                           required>
                </div>
                
                <div class="form-group">
                    <label for="message">Message:</label>
                    <textarea id="message" name="message" required>Test SMS from SOWING RTTC - <?php echo date('Y-m-d H:i:s'); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="format_type">Payload Format:</label>
                    <select id="format_type" name="format_type">
                        <option value="doc_format">Exact Documentation Format</option>
                        <option value="string_service_id">service_id as String</option>
                        <option value="no_response_type">Without response_type</option>
                    </select>
                </div>
                
                <button type="submit" name="send_sms" class="btn-success">Send Test SMS</button>
            </div>
        </form>
        
        <form method="POST">
            <div class="form-section">
                <h3>👤 Check Profile</h3>
                <p>Check your account profile and balance:</p>
                <button type="submit" name="check_profile" class="btn-info">Check Profile</button>
            </div>
        </form>
        
        <?php if (isset($runTests) && $runTests): ?>
            <?php testAllFormats(); ?>
        <?php endif; ?>
        
        <?php if (isset($profileInfo) && $profileInfo): ?>
        <div class="form-section">
            <h3>✅ Profile Information</h3>
            <pre><?php print_r($profileInfo); ?></pre>
        </div>
        <?php endif; ?>
        
        <div class="form-section">
            <h3>📚 API Documentation Summary</h3>
            <h4>Single SMS Endpoint: /sendsms</h4>
            <div class="debug-info">
<pre>{
  "api_key": "your_api_key",
  "service_id": 0,
  "mobile": "254707410000",
  "response_type": "json",
  "shortcode": "SENDERID",
  "message": "your message"
}</pre>
            </div>
            
            <h4>Multiple SMS Endpoint: /sendmultiple</h4>
            <div class="debug-info">
<pre>{
  "api_key": "your_api_key",
  "serviceId": "0",
  "from": "SENDERID",
  "messages": [
    {
      "mobile": "254707420000",
      "message": "message 1",
      "client_ref": 12345
    }
  ]
}</pre>
            </div>
            
            <h4>Profile Endpoint: /profile</h4>
            <div class="debug-info">
<pre>{
  "api_key": "your_api_key"
}</pre>
            </div>
        </div>
    </div>
</body>
</html>