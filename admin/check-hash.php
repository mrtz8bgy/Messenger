<!DOCTYPE html>
<html>
<head>
    <title>Test Admin Login</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial; padding: 50px; direction: ltr; }
        .success { color: green; }
        .error { color: red; }
        pre { background: #f0f0f0; padding: 15px; border-radius: 8px; }
        input, button { padding: 10px; margin: 5px; }
    </style>
</head>
<body>
    <h2>Test Admin Login API</h2>
    <form id="testForm">
        <input type="text" id="username" placeholder="Username" value="admin"><br>
        <input type="password" id="password" placeholder="Password" value="123456"><br>
        <button type="submit">Login</button>
    </form>
    <h3>Response:</h3>
    <pre id="result"></pre>
    
    <script>
        document.getElementById('testForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            
            document.getElementById('result').innerHTML = 'Loading...';
            
            try {
                const response = await fetch('api/admin-auth.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, password })
                });
                
                const data = await response.json();
                document.getElementById('result').innerHTML = JSON.stringify(data, null, 2);
                
                if (data.success) {
                    localStorage.setItem('admin', JSON.stringify(data.admin));
                    localStorage.setItem('admin_token', data.token);
                    setTimeout(() => {
                        window.location.href = 'index.html';
                    }, 1000);
                }
            } catch(error) {
                document.getElementById('result').innerHTML = 'Error: ' + error.message;
            }
        });
    </script>
</body>
</html>

