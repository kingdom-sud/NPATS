<?php
// Password validation test script
$passwords = [
    'Test123!',
    'Test@123',
    'Test123@',
    'test123@',
    'TEST123@',
    'Test123',
    'Test@',
    'Test123@ABC'
];

$oldPattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/';
$newPattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/';
$pattern = $newPattern;

echo "<h2>Password Validation Test</h2>";
echo "<p>Pattern: " . htmlspecialchars($pattern) . "</p>";
echo "<table border='1'>";
echo "<tr><th>Password</th><th>Valid</th><th>Contains Lower</th><th>Contains Upper</th><th>Contains Number</th><th>Contains Special</th></tr>";

foreach ($passwords as $password) {
    $hasLower = preg_match('/[a-z]/', $password);
    $hasUpper = preg_match('/[A-Z]/', $password);
    $hasNumber = preg_match('/\d/', $password);
    $hasSpecial = preg_match('/[@$!%*?&]/', $password);
    $isValid = preg_match($pattern, $password);
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($password) . "</td>";
    echo "<td>" . ($isValid ? "YES" : "NO") . "</td>";
    echo "<td>" . ($hasLower ? "YES" : "NO") . "</td>";
    echo "<td>" . ($hasUpper ? "YES" : "NO") . "</td>";
    echo "<td>" . ($hasNumber ? "YES" : "NO") . "</td>";
    echo "<td>" . ($hasSpecial ? "YES" : "NO") . "</td>";
    echo "</tr>";
}

echo "</table>";

// Test the specific pattern requirements
echo "<h2>Pattern Breakdown</h2>";
echo "<ul>";
echo "<li>(?=.*[a-z]) - Must contain at least one lowercase letter</li>";
echo "<li>(?=.*[A-Z]) - Must contain at least one uppercase letter</li>";
echo "<li>(?=.*\\d) - Must contain at least one digit</li>";
echo "<li>(?=.*[@$!%*?&]) - Must contain at least one special character from @$!%*?&</li>";
echo "<li>[A-Za-z\\d@$!%*?&] - Only these characters allowed</li>";
echo "</ul>";

// Test some edge cases
echo "<h2>Edge Case Tests</h2>";
$edgeCases = [
    'Password123@',  // Valid
    'MyPassword1!',  // Valid  
    'SecurePass123$', // Valid
    'Test123@#',     // Invalid (contains # not allowed)
    'Test123',       // Invalid (no special)
    'test123@',      // Invalid (no uppercase)
    'TEST123@',      // Invalid (no lowercase)
    'Test@',         // Invalid (no number)
];

echo "<table border='1'>";
echo "<tr><th>Password</th><th>Valid</th><th>Reason</th></tr>";

foreach ($edgeCases as $password) {
    $isValid = preg_match($pattern, $password);
    $reason = '';
    
    if (!$isValid) {
        if (!preg_match('/[a-z]/', $password)) $reason .= 'No lowercase. ';
        if (!preg_match('/[A-Z]/', $password)) $reason .= 'No uppercase. ';
        if (!preg_match('/\d/', $password)) $reason .= 'No number. ';
        if (!preg_match('/[@$!%*?&]/', $password)) $reason .= 'No special or wrong special. ';
        if (preg_match('/[^A-Za-z\d@$!%*?&]/', $password)) $reason .= 'Contains invalid characters. ';
    }
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($password) . "</td>";
    echo "<td>" . ($isValid ? "YES" : "NO") . "</td>";
    echo "<td>" . ($reason ?: "Valid") . "</td>";
    echo "</tr>";
}

echo "</table>";
?>
