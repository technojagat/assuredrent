[file name]: api-debug.blade.php
<!DOCTYPE html>
<html>
<head>
    <title>API Debug</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; }
        button { padding: 10px; margin: 5px; }
    </style>
</head>
<body>
    <h1>API Debug Tool</h1>
    
    <div>
        <h2>Base URL Test</h2>
        <button onclick="testBaseUrl()">Test Base URL</button>
        <pre id="baseUrlResult"></pre>
    </div>
    
    <div>
        <h2>API Find Test</h2>
        <input type="text" id="searchInput" value="123 Main St Toronto" style="width: 300px; padding: 8px;">
        <button onclick="testFind()">Test Find API</button>
        <pre id="findResult"></pre>
    </div>
    
    <div>
        <h2>API Retrieve Test</h2>
        <input type="text" id="idInput" value="CAN|1|test" style="width: 300px; padding: 8px;">
        <button onclick="testRetrieve()">Test Retrieve API</button>
        <pre id="retrieveResult"></pre>
    </div>
    
    <script>
        const baseUrl = '{{ url("/") }}';
        console.log('Base URL:', baseUrl);
        
        async function testBaseUrl() {
            const resultEl = document.getElementById('baseUrlResult');
            resultEl.textContent = 'Testing...';
            
            try {
                const response = await fetch(`${baseUrl}/test-api`);
                const data = await response.json();
                resultEl.innerHTML = `<span class="success">✓ Success</span>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                resultEl.innerHTML = `<span class="error">✗ Error: ${error.message}</span>`;
            }
        }
        
        async function testFind() {
            const search = document.getElementById('searchInput').value;
            const resultEl = document.getElementById('findResult');
            resultEl.textContent = 'Testing...';
            
            try {
                const url = `${baseUrl}/api/address/find?search=${encodeURIComponent(search)}`;
                console.log('Testing find URL:', url);
                
                const response = await fetch(url);
                const data = await response.json();
                resultEl.innerHTML = `<span class="success">✓ Success</span>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                resultEl.innerHTML = `<span class="error">✗ Error: ${error.message}</span>`;
            }
        }
        
        async function testRetrieve() {
            const id = document.getElementById('idInput').value;
            const resultEl = document.getElementById('retrieveResult');
            resultEl.textContent = 'Testing...';
            
            try {
                const url = `${baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`;
                console.log('Testing retrieve URL:', url);
                
                const response = await fetch(url);
                const data = await response.json();
                resultEl.innerHTML = `<span class="success">✓ Success</span>\n${JSON.stringify(data, null, 2)}`;
            } catch (error) {
                resultEl.innerHTML = `<span class="error">✗ Error: ${error.message}</span>`;
            }
        }
    </script>
</body>
</html>