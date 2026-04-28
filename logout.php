<?php
session_start();
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Terminating Session...</title>
</head>
<body>
    <script>
        sessionStorage.removeItem('monolith_ascended');
        window.location.href = "login.php";
    </script>
</body>
</html>