<?php
/**
 * generate_password.php - Password Hash Generator for UICT Library Admin Users
 * 
 * This tool generates secure password hashes for creating admin/staff accounts.
 * Run this script in your browser or command line.
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set the password you want to hash
$password = 'uictadmin123'; // Change this to your desired password

// Generate the hash
$hash = password_hash($password, PASSWORD_DEFAULT);

// Display the result
echo "<!DOCTYPE html>
<html>
<head>
    <title>Password Hash Generator - UICT Library</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: #f0f4f8;
            color: #1e293b;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        h1 {
            color: #002366;
            border-bottom: 3px solid #D4AF37;
            padding-bottom: 15px;
            margin-top: 0;
        }
        .hash-box {
            background: #1e293b;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            word-break: break-all;
            margin: 20px 0;
            border-left: 4px solid #D4AF37;
        }
        .info-box {
            background: #dcfce7;
            border-left: 4px solid #16a34a;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .warning-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .form-group {
            margin: 20px 0;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #334155;
        }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.2s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #002366;
        }
        .btn {
            padding: 12px 30px;
            background: #002366;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn:hover {
            background: #001a4d;
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }
        .btn-secondary:hover {
            background: #cbd5e1;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #f1f5f9;
            font-weight: 600;
            color: #475569;
        }
        .copy-btn {
            padding: 6px 15px;
            background: #e2e8f0;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: background 0.2s;
        }
        .copy-btn:hover {
            background: #cbd5e1;
        }
        .copied {
            background: #16a34a;
            color: white;
        }
    </style>
</head>
<body>
    <div class=\"container\">
        <h1>🔐 Password Hash Generator</h1>
        <p style=\"color: #64748b;\">Generate secure password hashes for UICT Library admin/staff accounts.</p>";

// Check if password was submitted
if (isset($_POST['password'])) {
    $password = trim($_POST['password']);
    if (strlen($password) < 4) {
        echo '<div class="warning-box">❌ Password must be at least 4 characters long.</div>';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $cost = password_get_info($hash)['options']['cost'] ?? 'default';
        
        echo "
        <div class=\"info-box\">
            <strong>✅ Hash Generated Successfully!</strong>
            <p style=\"margin: 10px 0 5px 0;\"><strong>Password:</strong> " . htmlspecialchars($password) . "</p>
            <p style=\"margin: 5px 0;\"><strong>Hash Cost:</strong> {$cost}</p>
        </div>
        
        <h3>📋 Your Password Hash</h3>
        <div class=\"hash-box\" id=\"hashDisplay\">" . htmlspecialchars($hash) . "</div>
        
        <button onclick=\"copyToClipboard()\" class=\"btn btn-secondary\" style=\"margin-bottom: 20px;\">📋 Copy Hash to Clipboard</button>
        
        <script>
        function copyToClipboard() {
            const hash = document.getElementById('hashDisplay').textContent;
            navigator.clipboard.writeText(hash).then(() => {
                const btn = event.target;
                btn.textContent = '✅ Copied!';
                btn.classList.add('copied');
                setTimeout(() => {
                    btn.textContent = '📋 Copy Hash to Clipboard';
                    btn.classList.remove('copied');
                }, 2000);
            });
        }
        </script>
        
        <h3>📝 SQL Insert Statement</h3>
        <div class=\"hash-box\" style=\"font-size: 12px; overflow-x: auto;\">
            INSERT INTO users (username, email, password_hash, role) VALUES 
            ('your_username', 'your_email@uict.ac.ug', '" . htmlspecialchars($hash) . "', 'staff');
        </div>";
    }
}

echo "
        <h3>✏️ Generate New Hash</h3>
        <form method=\"POST\" class=\"form-group\">
            <label for=\"password\">Enter Password:</label>
            <input type=\"text\" id=\"password\" name=\"password\" 
                   placeholder=\"Enter password to hash...\" 
                   value=\"" . (isset($password) ? htmlspecialchars($password) : '') . "\"
                   required>
            <br><br>
            <button type=\"submit\" class=\"btn\">🔒 Generate Hash</button>
        </form>

        <hr style=\"margin: 30px 0; border-color: #e2e8f0;\">

        <h3>👥 Default Admin Credentials</h3>
        <table>
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Password</th>
                    <th>Role</th>
                    <th>Hash</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>admin</strong></td>
                    <td>uictadmin123</td>
                    <td><span style=\"color: #002366; font-weight: 600;\">Admin</span></td>
                    <td style=\"font-size: 10px; word-break: break-all;\">\$2y\$10\$w/mOly.8y6u.U365WfL0iOqM.4I1qQpEksbXG9E5IisxU9.4WfG1O</td>
                </tr>
                <tr>
                    <td><strong>staff</strong></td>
                    <td>uictstaff123</td>
                    <td><span style=\"color: #475569; font-weight: 600;\">Staff</span></td>
                    <td style=\"font-size: 10px; word-break: break-all;\">\$2y\$10\$89g95N7S92gI1q6fS92fWum99Gq.3w6q9F2eWum99Gq.3w6q9F2eW</td>
                </tr>
            </tbody>
        </table>

        <div class=\"warning-box\">
            <strong>⚠️ Important Notes:</strong>
            <ul style=\"margin: 10px 0 0 20px;\">
                <li>Hashes are generated using <strong>bcrypt</strong> (PASSWORD_DEFAULT)</li>
                <li>Each hash is unique - even for the same password</li>
                <li>Use these hashes in your database <code>users</code> table</li>
                <li>Never store plain text passwords in the database</li>
                <li>This tool does <strong>not</strong> save any passwords</li>
            </ul>
        </div>

        <div style=\"margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0;\">
            <h3>🛠️ How to Use This Hash</h3>
            <ol style=\"color: #475569; line-height: 1.8;\">
                <li>Copy the generated hash above</li>
                <li>Go to phpMyAdmin or run SQL</li>
                <li>Insert a new user with the hash</li>
                <li>Example: 
                    <code style=\"background: #f1f5f9; padding: 2px 8px; border-radius: 4px; font-size: 12px;\">
                        INSERT INTO users (username, email, password_hash, role) VALUES ('staff2', 'staff2@uict.ac.ug', 'YOUR_HASH_HERE', 'staff');
                    </code>
                </li>
            </ol>
        </div>
    </div>
    
    <script>
        // Auto-focus on password input
        document.getElementById('password').focus();
    </script>
</body>
</html>";
?>