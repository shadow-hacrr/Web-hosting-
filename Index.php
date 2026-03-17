<?php
// Premium Web Hosting - HTML, CSS, JS Only
// Developed by Shadow
session_start();

// Handle file upload with custom URL
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Single file upload
    if (isset($_FILES['html_file']) && !empty($_FILES['html_file']['name'])) {
        $file = $_FILES['html_file'];
        $custom_url = trim($_POST['custom_url']) ?: generateCustomUrl($file['name']);
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            $file_name = $file['name'];
            $file_tmp = $file['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Allowed file types - ONLY HTML, CSS, JS, ZIP
            $allowed_types = ['html', 'htm', 'css', 'js', 'zip'];
            
            if (in_array($file_ext, $allowed_types)) {
                if (!is_dir('sites')) {
                    mkdir('sites', 0777, true);
                }
                
                // Clean custom URL
                $custom_url = cleanCustomUrl($custom_url);
                
                if ($file_ext === 'zip') {
                    // Handle ZIP file upload
                    $result = handleZipUpload($file_tmp, $custom_url);
                    if ($result['success']) {
                        $website_url = getWebsiteUrl($custom_url);
                        $_SESSION['success'] = "ZIP file extracted successfully! " . $result['message'];
                        $_SESSION['file_url'] = $website_url;
                        $_SESSION['file_name'] = $file_name;
                    } else {
                        $_SESSION['error'] = $result['message'];
                    }
                } else {
                    // Handle single file upload
                    $file_path = 'sites/' . $custom_url . '.' . $file_ext;
                    
                    // Check if URL already exists
                    if (file_exists($file_path)) {
                        $_SESSION['error'] = "This URL is already taken. Please choose a different one.";
                    } else {
                        if (move_uploaded_file($file_tmp, $file_path)) {
                            $website_url = getWebsiteUrl($custom_url);
                            $_SESSION['success'] = "File uploaded successfully!";
                            $_SESSION['file_url'] = $website_url;
                            $_SESSION['file_name'] = $file_name;
                        } else {
                            $_SESSION['error'] = "Error uploading file. Check folder permissions.";
                        }
                    }
                }
            } else {
                $_SESSION['error'] = "Only HTML, CSS, JavaScript, and ZIP files are allowed.";
            }
        } else {
            $_SESSION['error'] = "File upload error. Please try again. Error code: " . $file['error'];
        }
    }
    
    // Code editor upload
    elseif (isset($_POST['html_code'])) {
        $html_code = $_POST['html_code'];
        $custom_url = trim($_POST['code_custom_url']) ?: generateCustomUrl('my-website');
        
        if (!empty($html_code)) {
            if (!is_dir('sites')) {
                mkdir('sites', 0777, true);
            }
            
            $custom_url = cleanCustomUrl($custom_url);
            $file_path = 'sites/' . $custom_url . '.html';
            
            // Check if URL already exists
            if (file_exists($file_path)) {
                $_SESSION['error'] = "This URL is already taken. Please choose a different one.";
            } else {
                if (file_put_contents($file_path, $html_code)) {
                    $website_url = getWebsiteUrl($custom_url);
                    $_SESSION['success'] = "Website created successfully!";
                    $_SESSION['file_url'] = $website_url;
                    $_SESSION['file_name'] = $custom_url . '.html';
                } else {
                    $_SESSION['error'] = "Error creating file. Check folder permissions.";
                }
            }
        } else {
            $_SESSION['error'] = "Please enter HTML code.";
        }
    }
    
    header("Location: index.php");
    exit;
}

// Handle ZIP file upload and extraction
function handleZipUpload($zip_tmp, $custom_url) {
    if (!class_exists('ZipArchive')) {
        return ['success' => false, 'message' => 'ZIP extraction not supported on this server.'];
    }
    
    $zip = new ZipArchive();
    $result = ['success' => false, 'message' => ''];
    
    if ($zip->open($zip_tmp) === TRUE) {
        $extract_path = 'sites/' . $custom_url;
        
        // Create directory for extracted files
        if (!is_dir($extract_path)) {
            mkdir($extract_path, 0777, true);
        }
        
        $allowed_extensions = ['html', 'htm', 'css', 'js', 'txt'];
        $has_html = false;
        $extracted_files = [];
        
        // Extract allowed files only
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            // Skip directories and non-allowed files
            if (substr($filename, -1) === '/' || !in_array($file_ext, $allowed_extensions)) {
                continue;
            }
            
            // Extract file
            $file_content = $zip->getFromIndex($i);
            $safe_filename = basename($filename);
            
            if ($file_content !== false) {
                file_put_contents($extract_path . '/' . $safe_filename, $file_content);
                $extracted_files[] = $safe_filename;
                
                if ($file_ext === 'html' || $file_ext === 'htm') {
                    $has_html = true;
                }
            }
        }
        
        $zip->close();
        
        if ($has_html) {
            $result['success'] = true;
            $result['message'] = count($extracted_files) . " files extracted successfully.";
        } else {
            // Clean up if no HTML file found
            array_map('unlink', glob("$extract_path/*"));
            rmdir($extract_path);
            $result['message'] = "ZIP file must contain at least one HTML file.";
        }
    } else {
        $result['message'] = "Failed to open ZIP file.";
    }
    
    return $result;
}

// Generate custom URL from filename
function generateCustomUrl($filename) {
    $name = pathinfo($filename, PATHINFO_FILENAME);
    $name = preg_replace('/[^a-z0-9]/', '-', strtolower($name));
    $name = preg_replace('/-+/', '-', $name);
    $name = trim($name, '-');
    return $name ?: 'my-site';
}

// Clean custom URL
function cleanCustomUrl($url) {
    $url = preg_replace('/[^a-z0-9-]/', '', strtolower($url));
    $url = preg_replace('/-+/', '-', $url);
    $url = trim($url, '-');
    return $url ?: 'my-site';
}

// Get website full URL
function getWebsiteUrl($path) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $base_url = $protocol . '://' . $host . dirname($_SERVER['PHP_SELF']);
    return rtrim($base_url, '/') . '/view.php?site=' . $path;
}

// Get list of uploaded sites
$uploaded_sites = [];
$total_size = 0;

if (is_dir('sites')) {
    $files = scandir('sites');
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $file_path = 'sites/' . $file;
            
            if (is_dir($file_path)) {
                // Handle directory (ZIP extracted sites)
                $html_files = glob($file_path . '/*.{html,htm}', GLOB_BRACE);
                if (!empty($html_files)) {
                    $main_file = basename($html_files[0]);
                    $site_name = $file;
                    
                    $uploaded_sites[] = [
                        'name' => $site_name,
                        'filename' => $file,
                        'url' => getWebsiteUrl($site_name),
                        'time' => filemtime($file_path),
                        'size' => getDirectorySize($file_path),
                        'type' => 'zip',
                        'is_dir' => true
                    ];
                    
                    $total_size += getDirectorySize($file_path);
                }
            } else {
                // Handle single files
                $file_ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                
                // Only show allowed file types
                if (in_array($file_ext, ['html', 'htm', 'css', 'js'])) {
                    $site_name = pathinfo($file, PATHINFO_FILENAME);
                    
                    $uploaded_sites[] = [
                        'name' => $site_name,
                        'filename' => $file,
                        'url' => getWebsiteUrl($site_name),
                        'time' => filemtime($file_path),
                        'size' => filesize($file_path),
                        'type' => $file_ext,
                        'is_dir' => false
                    ];
                    
                    $total_size += filesize($file_path);
                }
            }
        }
    }
    
    // Sort by newest first
    usort($uploaded_sites, function($a, $b) {
        return $b['time'] - $a['time'];
    });
}

// Get directory size recursively
function getDirectorySize($path) {
    $total_size = 0;
    $files = scandir($path);
    
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $file_path = $path . '/' . $file;
            if (is_file($file_path)) {
                $total_size += filesize($file_path);
            } elseif (is_dir($file_path)) {
                $total_size += getDirectorySize($file_path);
            }
        }
    }
    
    return $total_size;
}

// Convert bytes to human readable format
function formatSize($bytes) {
    if ($bytes == 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shadow Host - Premium Web Hosting</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #818cf8;
            --secondary: #ec4899;
            --accent: #06b6d4;
            --dark: #0f172a;
            --darker: #020617;
            --light: #f8fafc;
            --gray: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: var(--darker);
            min-height: 100vh;
            color: var(--light);
            overflow-x: hidden;
        }
        
        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }
        
        .bg-animation::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at 20% 80%, rgba(99, 102, 241, 0.15) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(236, 72, 153, 0.15) 0%, transparent 50%),
                        radial-gradient(circle at 40% 40%, rgba(6, 182, 212, 0.1) 0%, transparent 50%);
            animation: bgMove 20s ease-in-out infinite;
        }
        
        @keyframes bgMove {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -30px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
        }
        
        .grid-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(99, 102, 241, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(99, 102, 241, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: -1;
            pointer-events: none;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header */
        .header {
            text-align: center;
            padding: 60px 20px 40px;
            position: relative;
        }
        
        .logo {
            display: inline-flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .logo-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            box-shadow: 0 10px 40px rgba(99, 102, 241, 0.4);
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .logo-text {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--light) 0%, var(--primary-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -1px;
        }
        
        .header p {
            color: var(--gray);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto 30px;
            line-height: 1.6;
        }
        
        .badge-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }
        
        .badge {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .badge:hover {
            transform: translateY(-2px);
            border-color: var(--primary);
            box-shadow: 0 5px 20px rgba(99, 102, 241, 0.2);
        }
        
        .badge i {
            font-size: 1rem;
        }
        
        .badge.html i { color: #e34c26; }
        .badge.css i { color: #264de4; }
        .badge.js i { color: #f7df1e; }
        .badge.zip i { color: #a855f7; }
        
        .domain-box {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 16px 24px;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9rem;
            color: var(--primary-light);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        
        .domain-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(99, 102, 241, 0.2), transparent);
            animation: shimmer 3s infinite;
        }
        
        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }
        
        .domain-box i {
            color: var(--success);
        }
        
        /* Main Layout */
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 900px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }
        
        /* Cards */
        .card {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 30px;
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        }
        
        .card-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--light);
        }
        
        .card-title i {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            padding: 5px;
            background: rgba(0,0,0,0.2);
            border-radius: 12px;
        }
        
        .tab {
            flex: 1;
            padding: 12px 20px;
            border: none;
            background: transparent;
            color: var(--gray);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .tab:hover {
            color: var(--light);
        }
        
        .tab.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        
        .tab-content {
            display: none;
            animation: fadeIn 0.4s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Form Elements */
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        input[type="text"], textarea {
            width: 100%;
            padding: 14px 18px;
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: var(--light);
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        
        input[type="text"]:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        textarea {
            min-height: 250px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.85rem;
            line-height: 1.6;
            resize: vertical;
        }
        
        /* File Input */
        .file-drop-zone {
            border: 2px dashed var(--glass-border);
            border-radius: 16px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: rgba(0,0,0,0.2);
            position: relative;
            overflow: hidden;
        }
        
        .file-drop-zone::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(236, 72, 153, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .file-drop-zone:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .file-drop-zone:hover::before {
            opacity: 1;
        }
        
        .file-drop-zone i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 15px;
            display: block;
            position: relative;
            z-index: 1;
        }
        
        .file-drop-zone h3 {
            font-size: 1.1rem;
            margin-bottom: 8px;
            color: var(--light);
            position: relative;
            z-index: 1;
        }
        
        .file-drop-zone p {
            color: var(--gray);
            font-size: 0.85rem;
            position: relative;
            z-index: 1;
        }
        
        .file-input {
            display: none;
        }
        
        .file-selected {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 15px;
            padding: 12px 16px;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 10px;
            color: var(--success);
            font-size: 0.9rem;
        }
        
        /* URL Preview */
        .url-preview-box {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(236, 72, 153, 0.05));
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 12px;
            padding: 16px;
            margin-top: 10px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.85rem;
            color: var(--primary-light);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .url-preview-box i {
            color: var(--primary);
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 28px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.4);
        }
        
        .btn-block {
            width: 100%;
            padding: 16px;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success), #059669);
        }
        
        .btn-success:hover {
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
        }
        
        .btn-secondary {
            background: var(--glass);
            border: 1px solid var(--glass-border);
        }
        
        .btn-secondary:hover {
            background: rgba(255,255,255,0.1);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        
        /* Messages */
        .message {
            padding: 20px;
            border-radius: 16px;
            margin-bottom: 30px;
            backdrop-filter: blur(10px);
            border: 1px solid;
            animation: slideIn 0.4s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .message.success {
            background: rgba(16, 185, 129, 0.1);
            border-color: rgba(16, 185, 129, 0.2);
            color: var(--success);
        }
        
        .message.error {
            background: rgba(239, 68, 68, 0.1);
            border-color: rgba(239, 68, 68, 0.2);
            color: var(--error);
        }
        
        .url-result {
            background: rgba(0,0,0,0.3);
            border-radius: 12px;
            padding: 16px;
            margin-top: 15px;
        }
        
        .url-result a {
            color: var(--primary-light);
            text-decoration: none;
            font-family: 'JetBrains Mono', monospace;
            word-break: break-all;
        }
        
        /* Site List */
        .site-list {
            max-height: 500px;
            overflow-y: auto;
            padding-right: 10px;
        }
        
        .site-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .site-list::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        
        .site-list::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }
        
        .site-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: rgba(0,0,0,0.2);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            margin-bottom: 12px;
            transition: all 0.3s ease;
        }
        
        .site-item:hover {
            transform: translateX(5px);
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.05);
        }
        
        .site-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        
        .site-icon.html { 
            background: rgba(227, 76, 38, 0.2); 
            color: #e34c26;
        }
        .site-icon.css { 
            background: rgba(38, 77, 228, 0.2); 
            color: #264de4;
        }
        .site-icon.js { 
            background: rgba(247, 223, 30, 0.2); 
            color: #f7df1e;
        }
        .site-icon.zip { 
            background: rgba(168, 85, 247, 0.2); 
            color: #a855f7;
        }
        
        .site-info {
            flex: 1;
            min-width: 0;
        }
        
        .site-name {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .site-type {
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .site-type.html { background: rgba(227, 76, 38, 0.2); color: #e34c26; }
        .site-type.css { background: rgba(38, 77, 228, 0.2); color: #264de4; }
        .site-type.js { background: rgba(247, 223, 30, 0.2); color: #f7df1e; }
        .site-type.zip { background: rgba(168, 85, 247, 0.2); color: #a855f7; }
        
        .site-url {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.8rem;
            color: var(--gray);
            margin-bottom: 6px;
            word-break: break-all;
        }
        
        .site-meta {
            display: flex;
            gap: 15px;
            font-size: 0.8rem;
            color: var(--gray);
        }
        
        .site-meta i {
            margin-right: 5px;
        }
        
        .site-actions {
            display: flex;
            gap: 8px;
        }
        
        .site-actions .btn {
            padding: 10px 16px;
            font-size: 0.85rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--light);
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(236, 72, 153, 0.05));
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--light), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Footer */
        footer {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
            border-top: 1px solid var(--glass-border);
            margin-top: 20px;
        }
        
        .footer-logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--light);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .footer-logo span {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Notification */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--success), #059669);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            transform: translateX(400px);
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }
        
        .notification.show {
            transform: translateX(0);
        }
        
        .notification i {
            font-size: 1.3rem;
        }
        
        /* Responsive */
        @media (max-width: 600px) {
            .logo-text {
                font-size: 1.8rem;
            }
            
            .card {
                padding: 20px;
            }
            
            .site-item {
                flex-wrap: wrap;
            }
            
            .site-actions {
                width: 100%;
                margin-top: 15px;
            }
            
            .site-actions .btn {
                flex: 1;
            }
        }
    </style>
</head>
<body>
    <div class="bg-animation"></div>
    <div class="grid-overlay"></div>
    
    <div class="notification" id="notification">
        <i class="fas fa-check-circle"></i>
        <span>URL copied to clipboard!</span>
    </div>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-cloud-upload-alt"></i>
                </div>
                <div class="logo-text">Shadow Host</div>
            </div>
            <p>Premium static web hosting for HTML, CSS, and JavaScript files. Deploy in seconds with custom URLs.</p>
            
            <div class="badge-container">
                <div class="badge html">
                    <i class="fab fa-html5"></i> HTML
                </div>
                <div class="badge css">
                    <i class="fab fa-css3-alt"></i> CSS
                </div>
                <div class="badge js">
                    <i class="fab fa-js"></i> JavaScript
                </div>
                <div class="badge zip">
                    <i class="fas fa-file-archive"></i> ZIP
                </div>
            </div>
            
            <div class="domain-box">
                <i class="fas fa-globe"></i>
                <span>https://<?php echo $_SERVER['HTTP_HOST']; ?>/view.php?site=your-site</span>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="message success">
                <div style="margin-bottom: 15px;">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; ?>
                </div>
                <?php if (isset($_SESSION['file_url'])): ?>
                    <div class="url-result">
                        <strong style="color: var(--light); display: block; margin-bottom: 10px;">Your Website URL:</strong>
                        <a href="<?php echo $_SESSION['file_url']; ?>" target="_blank" id="success-url">
                            <?php echo $_SESSION['file_url']; ?>
                        </a>
                        <button onclick="copyToClipboard('<?php echo $_SESSION['file_url']; ?>')" class="btn btn-secondary" style="width: 100%; margin-top: 15px;">
                            <i class="fas fa-copy"></i> Copy URL to Clipboard
                        </button>
                    </div>
                <?php endif; ?>
                <?php 
                unset($_SESSION['success']); 
                unset($_SESSION['file_url']);
                unset($_SESSION['file_name']);
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; ?>
                <?php 
                unset($_SESSION['error']);
                unset($_SESSION['success']);
                unset($_SESSION['file_url']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Left Column - Upload -->
            <div>
                <div class="card">
                    <h2 class="card-title">
                        <i class="fas fa-rocket"></i>
                        Deploy New Site
                    </h2>
                    
                    <div class="tabs">
                        <button class="tab active" onclick="switchTab('single-tab', this)">
                            <i class="fas fa-file-upload"></i> Upload File
                        </button>
                        <button class="tab" onclick="switchTab('code-tab', this)">
                            <i class="fas fa-code"></i> Code Editor
                        </button>
                    </div>
                    
                    <!-- Single File Upload Tab -->
                    <div class="tab-content active" id="single-tab">
                        <form method="POST" enctype="multipart/form-data" id="upload-form">
                            <div class="form-group">
                                <label>Site Name</label>
                                <input type="text" name="custom_url" placeholder="my-awesome-site" id="single-url" required>
                                <div class="url-preview-box">
                                    <i class="fas fa-link"></i>
                                    <span id="single-preview-url">https://<?php echo $_SERVER['HTTP_HOST']; ?>/view.php?site=my-awesome-site</span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Upload File</label>
                                <div class="file-drop-zone" onclick="document.getElementById('html_file').click()">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <h3>Drop your file here or click to browse</h3>
                                    <p>Supports HTML, CSS, JS, and ZIP files up to 10MB</p>
                                </div>
                                <input type="file" id="html_file" name="html_file" accept=".html,.htm,.css,.js,.zip" class="file-input" required>
                                <div id="file-name"></div>
                            </div>
                            
                            <button type="submit" class="btn btn-block">
                                <i class="fas fa-rocket"></i> Deploy Site
                            </button>
                        </form>
                    </div>
                    
                    <!-- Code Editor Tab -->
                    <div class="tab-content" id="code-tab">
                        <form method="POST">
                            <div class="form-group">
                                <label>Site Name</label>
                                <input type="text" name="code_custom_url" placeholder="my-website" id="code-url" required>
                                <div class="url-preview-box">
                                    <i class="fas fa-link"></i>
                                    <span id="code-preview-url">https://<?php echo $_SERVER['HTTP_HOST']; ?>/view.php?site=my-website</span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>HTML Code</label>
                                <textarea name="html_code" placeholder="<!DOCTYPE html>
<html>
<head>
    <title>My Site</title>
</head>
<body>
    <h1>Hello World</h1>
</body>
</html>" required><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Shadow Site</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .container {
            text-align: center;
            padding: 40px;
        }
        h1 { font-size: 3rem; margin-bottom: 20px; }
        p { font-size: 1.2rem; opacity: 0.9; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Welcome to Shadow Host!</h1>
        <p>Your website is now live and running.</p>
    </div>
</body>
</html></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-block">
                                <i class="fas fa-magic"></i> Create Website
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($uploaded_sites); ?></div>
                        <div class="stat-label">Sites Hosted</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formatSize($total_size); ?></div>
                        <div class="stat-label">Total Size</div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Sites List -->
            <div>
                <div class="card">
                    <h2 class="card-title">
                        <i class="fas fa-globe"></i>
                        Your Deployed Sites
                    </h2>
                    
                    <div class="site-list">
                        <?php if (!empty($uploaded_sites)): ?>
                            <?php foreach($uploaded_sites as $site): ?>
                                <?php 
                                $file_type = $site['type'];
                                $icon_class = 'html';
                                $icon_name = 'code';
                                if ($file_type === 'css') { $icon_class = 'css'; $icon_name = 'css3-alt'; }
                                elseif ($file_type === 'js') { $icon_class = 'js'; $icon_name = 'js'; }
                                elseif ($file_type === 'zip') { $icon_class = 'zip'; $icon_name = 'archive'; }
                                ?>
                                <div class="site-item">
                                    <div class="site-icon <?php echo $icon_class; ?>">
                                        <i class="fab fa-<?php echo $icon_name; ?>"></i>
                                    </div>
                                    <div class="site-info">
                                        <div class="site-name">
                                            <span class="site-type <?php echo $icon_class; ?>"><?php echo strtoupper($file_type); ?></span>
                                            <?php echo $site['name']; ?>
                                            <?php if ($site['is_dir']): ?>
                                                <span style="color: var(--gray); font-size: 0.75rem;">
                                                    <i class="fas fa-folder"></i> Multi-file
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="site-url"><?php echo $site['url']; ?></div>
                                        <div class="site-meta">
                                            <span><i class="fas fa-weight-hanging"></i> <?php echo formatSize($site['size']); ?></span>
                                            <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y', $site['time']); ?></span>
                                        </div>
                                    </div>
                                    <div class="site-actions">
                                        <a href="<?php echo $site['url']; ?>" target="_blank" class="btn btn-success">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                        <button onclick="copyToClipboard('<?php echo $site['url']; ?>')" class="btn btn-secondary">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-satellite-dish"></i>
                                <h3>No Sites Deployed Yet</h3>
                                <p>Upload your first file to get started with Shadow Host</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer>
            <div class="footer-logo">
                <i class="fas fa-bolt"></i>
                <span>Shadow</span> Host
            </div>
            <p>Premium Static Hosting Platform</p>
            <p style="margin-top: 10px; font-size: 0.85rem;">© 2026 Shadow. All rights reserved.</p>
        </footer>
    </div>

    <script>
        // Tab switching
        function switchTab(tabId, btn) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active from all buttons
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }

        // URL preview update
        function updateUrlPreview(inputId, previewId, baseUrl) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);
            
            input.addEventListener('input', function() {
                let url = this.value.trim().toLowerCase();
                url = url.replace(/[^a-z0-9-]/g, '-');
                url = url.replace(/-+/g, '-');
                url = url.replace(/^-|-$/g, '');
                
                if (url === '') {
                    url = 'my-site';
                }
                
                preview.textContent = baseUrl + url;
            });
        }

        // Initialize URL previews
        const baseUrl = 'https://<?php echo $_SERVER['HTTP_HOST']; ?>/view.php?site=';
        updateUrlPreview('single-url', 'single-preview-url', baseUrl);
        updateUrlPreview('code-url', 'code-preview-url', baseUrl);

        // File input display
        document.getElementById('html_file').addEventListener('change', function(e) {
            const fileNameDiv = document.getElementById('file-name');
            if (this.files.length > 0) {
                const file = this.files[0];
                const fileExt = file.name.split('.').pop().toLowerCase();
                const allowedExt = ['html', 'htm', 'css', 'js', 'zip'];
                
                if (!allowedExt.includes(fileExt)) {
                    fileNameDiv.innerHTML = '<div class="file-selected" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); color: var(--error);"><i class="fas fa-exclamation-triangle"></i> Invalid file type. Only HTML, CSS, JS, ZIP allowed.</div>';
                    this.value = '';
                    return;
                }
                
                fileNameDiv.innerHTML = '<div class="file-selected"><i class="fas fa-check-circle"></i> Selected: ' + file.name + ' (' + formatFileSize(file.size) + ')</div>';
                
                // Auto-fill URL from filename
                const filename = file.name.replace(/\.[^/.]+$/, "");
                const cleanName = filename.toLowerCase().replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                document.getElementById('single-url').value = cleanName;
                document.getElementById('single-preview-url').textContent = baseUrl + (cleanName || 'my-site');
            } else {
                fileNameDiv.innerHTML = '';
            }
        });

        // Format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 B';
            const units = ['B', 'KB', 'MB', 'GB'];
            const pow = Math.floor(Math.log(bytes) / Math.log(1024));
            return Math.round(bytes / Math.pow(1024, pow) * 100) / 100 + ' ' + units[pow];
        }

        // Copy to clipboard function
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showNotification('URL copied to clipboard!');
            }).catch(err => {
                showNotification('Failed to copy URL', true);
            });
        }

        // Show notification
        function showNotification(message, isError = false) {
            const notification = document.getElementById('notification');
            notification.innerHTML = isError 
                ? '<i class="fas fa-exclamation-circle"></i><span>' + message + '</span>'
                : '<i class="fas fa-check-circle"></i><span>' + message + '</span>';
            
            if (isError) {
                notification.style.background = 'linear-gradient(135deg, var(--error), #dc2626)';
            } else {
                notification.style.background = 'linear-gradient(135deg, var(--success), #059669)';
            }
            
            notification.classList.add('show');
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const urlInput = this.querySelector('input[type="text"]');
                if (urlInput) {
                    let url = urlInput.value.trim().toLowerCase();
                    url = url.replace(/[^a-z0-9-]/g, '-');
                    url = url.replace(/-+/g, '-');
                    url = url.replace(/^-|-$/g, '');
                    urlInput.value = url || 'my-site';
                }
            });
        });

        // Drag and drop effects
        const dropZone = document.querySelector('.file-drop-zone');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight(e) {
            dropZone.style.borderColor = 'var(--primary)';
            dropZone.style.background = 'rgba(99, 102, 241, 0.1)';
        }
        
        function unhighlight(e) {
            dropZone.style.borderColor = 'var(--glass-border)';
            dropZone.style.background = 'rgba(0,0,0,0.2)';
        }
        
        dropZone.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            document.getElementById('html_file').files = files;
            
            // Trigger change event
            const event = new Event('change');
            document.getElementById('html_file').dispatchEvent(event);
        }
    </script>
</body>
</html>
