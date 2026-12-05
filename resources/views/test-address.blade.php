<!DOCTYPE html>
<html>
<head>
    <title>Address API Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .section { margin-bottom: 30px; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        input { width: 100%; padding: 10px; margin: 10px 0; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow: auto; max-height: 500px; }
        .result { margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Address API Debug Tool</h1>
        
        <div class="section">
            <h2>1. Test Canada Post API Directly</h2>
            <input type="text" id="directSearch" placeholder="Enter address (e.g., 123 Main St Toronto)" value="123 Main St Toronto">
            <button onclick="testDirectAPI()">Test Direct API</button>
            <div id="directResult" class="result"></div>
        </div>
        
        <div class="section">
            <h2>2. Test Your API Endpoints</h2>
            <input type="text" id="apiSearch" placeholder="Enter address (e.g., 123 Main St Toronto)" value="123 Main St Toronto">
            <button onclick="testYourAPI()">Test Your API</button>
            <div id="apiResult" class="result"></div>
        </div>
        
        <div class="section">
            <h2>3. Test Database Values</h2>
            <button onclick="testDatabase()">Check Database Values</button>
            <div id="dbResult" class="result"></div>
        </div>
    </div>
    
    <script>
        function testDirectAPI() {
            const search = document.getElementById('directSearch').value;
            const resultDiv = document.getElementById('directResult');
            resultDiv.innerHTML = '<p>Testing... <span class="spinner">↻</span></p>';
            
            fetch(`/test-canada-post-api?search=${encodeURIComponent(search)}`)
                .then(r => r.json())
                .then(data => {
                    resultDiv.innerHTML = `
                        <h3>Direct API Response:</h3>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                })
                .catch(err => {
                    resultDiv.innerHTML = `<p style="color: red;">Error: ${err.message}</p>`;
                });
        }
        
        function testYourAPI() {
            const search = document.getElementById('apiSearch').value;
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = '<p>Testing... <span class="spinner">↻</span></p>';
            
            // Test find endpoint
            fetch(`/api/address/find?search=${encodeURIComponent(search)}`)
                .then(r => r.json())
                .then(findData => {
                    let retrieveData = null;
                    
                    if (findData.success && findData.data && findData.data.length > 0) {
                        const firstId = findData.data[0].Id;
                        return fetch(`/api/address/retrieve?id=${encodeURIComponent(firstId)}`)
                            .then(r => r.json())
                            .then(retrieveData => {
                                resultDiv.innerHTML = `
                                    <h3>Your API Response:</h3>
                                    <h4>Find Endpoint:</h4>
                                    <pre>${JSON.stringify(findData, null, 2)}</pre>
                                    <h4>Retrieve Endpoint:</h4>
                                    <pre>${JSON.stringify(retrieveData, null, 2)}</pre>
                                `;
                            });
                    } else {
                        resultDiv.innerHTML = `
                            <h3>Your API Response:</h3>
                            <h4>Find Endpoint (no results):</h4>
                            <pre>${JSON.stringify(findData, null, 2)}</pre>
                        `;
                    }
                })
                .catch(err => {
                    resultDiv.innerHTML = `<p style="color: red;">Error: ${err.message}</p>`;
                });
        }
        
        function testDatabase() {
            const resultDiv = document.getElementById('dbResult');
            resultDiv.innerHTML = '<p>Checking database... <span class="spinner">↻</span></p>';
            
            fetch('/test-database-values')
                .then(r => r.json())
                .then(data => {
                    resultDiv.innerHTML = `
                        <h3>Database Values:</h3>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                })
                .catch(err => {
                    resultDiv.innerHTML = `<p style="color: red;">Error: ${err.message}</p>`;
                });
        }
    </script>
</body>
</html>
