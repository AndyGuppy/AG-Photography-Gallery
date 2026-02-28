<?php
echo "SUCCESS! PHP is working!";
echo "<br>Current directory: " . __DIR__;
echo "<br>File exists: " . (file_exists('admin/login.php') ? 'YES' : 'NO');
phpinfo();
