$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.Net.Http

$baseUri = [Uri]'http://127.0.0.1:8000/api/v1/'
$authPaths = @{
    Login = 'auth/login'
    Me = 'auth/me'
    Logout = 'auth/logout'
}
$authMethods = @{
    Login = 'POST'
    Me = 'GET'
    Logout = 'POST'
}
$endpointContracts = @(
    @{ Name = 'Login'; ExpectedPath = '/api/v1/auth/login' }
    @{ Name = 'Me'; ExpectedPath = '/api/v1/auth/me' }
    @{ Name = 'Logout'; ExpectedPath = '/api/v1/auth/logout' }
)
foreach ($contract in $endpointContracts) {
    $resolvedUri = [Uri]::new($baseUri, $authPaths[$contract.Name])
    if ($resolvedUri.AbsolutePath -ne $contract.ExpectedPath) {
        throw "Path API $($contract.Name) tidak sesuai kontrak."
    }
}

$tcp = [System.Net.Sockets.TcpClient]::new()
try {
    $connect = $tcp.ConnectAsync('127.0.0.1', 8000)
    if (-not $connect.Wait(3000) -or -not $tcp.Connected) {
        throw 'Laravel belum merespons pada 127.0.0.1:8000. Jalankan server lokal terlebih dahulu.'
    }
}
finally {
    $tcp.Dispose()
}

$http = [System.Net.Http.HttpClient]::new()
$http.Timeout = [TimeSpan]::FromSeconds(10)

function Invoke-AuthJsonRequest {
    param(
        [Parameter(Mandatory)][string]$Method,
        [Parameter(Mandatory)][string]$Path,
        [object]$Payload,
        [string]$BearerToken
    )

    $request = [System.Net.Http.HttpRequestMessage]::new(
        [System.Net.Http.HttpMethod]::new($Method),
        [Uri]::new($baseUri, $Path)
    )
    $response = $null

    try {
        $request.Headers.Accept.ParseAdd('application/json')
        if ($BearerToken) {
            $request.Headers.Authorization = [System.Net.Http.Headers.AuthenticationHeaderValue]::new('Bearer', $BearerToken)
        }
        if ($null -ne $Payload) {
            $json = ConvertTo-Json -InputObject $Payload -Compress
            $request.Content = [System.Net.Http.StringContent]::new($json, [Text.Encoding]::UTF8, 'application/json')
            $json = $null
        }

        $response = $http.SendAsync($request).GetAwaiter().GetResult()
        $status = [int]$response.StatusCode
        $bodyText = $response.Content.ReadAsStringAsync().GetAwaiter().GetResult()
        $body = $null
        if ($bodyText) {
            try { $body = ConvertFrom-Json -InputObject $bodyText } catch { $body = $null }
        }

        return [PSCustomObject]@{ Status = $status; Body = $body }
    }
    finally {
        if ($response) { $response.Dispose() }
        $request.Dispose()
        $bodyText = $null
        $body = $null
        $json = $null
    }
}

function Test-RoleAuthentication {
    param(
        [Parameter(Mandatory)][string]$Label,
        [Parameter(Mandatory)][string]$ExpectedRole
    )

    $loginId = Read-Host "Login ID akun $Label"
    $securePassword = Read-Host "Password akun $Label (input tersembunyi)" -AsSecureString
    $passwordPointer = [IntPtr]::Zero
    $passwordText = $null
    $token = $null
    $logoutPassed = $false

    try {
        $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
        $passwordText = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
        $loginPayload = @{ login_id = $loginId; password = $passwordText }
        $login = Invoke-AuthJsonRequest -Method $authMethods.Login -Path $authPaths.Login -Payload $loginPayload
        $loginPayload = $null
        $passwordText = $null
        $token = [string]$login.Body.data.access_token

        if ($login.Status -ne 200 -or $login.Body.data.user.role -ne $ExpectedRole -or -not $token) {
            throw "Login $Label gagal atau role tidak sesuai (HTTP $($login.Status)). Body respons tidak ditampilkan."
        }

        $login = $null
        $me = Invoke-AuthJsonRequest -Method $authMethods.Me -Path $authPaths.Me -BearerToken $token
        if ($me.Status -ne 200 -or $me.Body.data.role -ne $ExpectedRole) {
            throw "Pemeriksaan /me untuk $Label gagal (HTTP $($me.Status)). Body respons tidak ditampilkan."
        }
        $me = $null

        $logout = Invoke-AuthJsonRequest -Method $authMethods.Logout -Path $authPaths.Logout -BearerToken $token
        if ($logout.Status -ne 200) {
            throw "Logout $Label gagal (HTTP $($logout.Status)). Body respons tidak ditampilkan."
        }
        $logoutPassed = $true
        $logout = $null

        $revoked = Invoke-AuthJsonRequest -Method $authMethods.Me -Path $authPaths.Me -BearerToken $token
        if ($revoked.Status -ne 401) {
            throw "Token logout $Label masih dapat digunakan (HTTP $($revoked.Status))."
        }
        $revoked = $null

        Write-Host "$Label`: login 200, /me 200, logout 200, token revoked 401 - PASS (role $ExpectedRole)."
    }
    finally {
        if ($token -and -not $logoutPassed) {
            try { [void](Invoke-AuthJsonRequest -Method $authMethods.Logout -Path $authPaths.Logout -BearerToken $token) } catch { }
        }
        if ($passwordPointer -ne [IntPtr]::Zero) {
            [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
        }
        if ($securePassword) { $securePassword.Dispose() }
        $passwordText = $null
        $token = $null
        $loginId = $null
        $securePassword = $null
    }
}

try {
    Test-RoleAuthentication -Label 'mahasiswa' -ExpectedRole 'student'
    Test-RoleAuthentication -Label 'dosen' -ExpectedRole 'lecturer'
}
catch {
    Write-Error $_.Exception.Message
    exit 1
}
finally {
    $http.Dispose()
}
