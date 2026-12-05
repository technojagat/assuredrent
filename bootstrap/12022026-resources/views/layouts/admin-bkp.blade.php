<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Dashboard') | LandlordTenant</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body, html {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f4f6f9;
      height: 100%;
    }
    .admin-wrapper {
      display: flex;
      height: 100vh;
      overflow: hidden;
    }
    .sidebar {
      width: 240px;
      /*background: linear-gradient(135deg, #6A5AE0, #864DD5);*/
      background: linear-gradient(135deg, #18152e, #06010e);
      color: #fff;
      transition: width 0.3s;
      flex-shrink: 0;
      display: flex;
      flex-direction: column;
    }
    .sidebar.collapsed {
      width: 70px;
    }
    .sidebar .brand {
      background: #000;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .sidebar .brand img {
      max-width: 100%;
      height: auto;
    }
    .main-content {
      flex: 1;
      display: flex;
      flex-direction: column;
    }
    .navbar {
      background: #fff;
      padding: 15px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid #ddd;
    }
    .navbar .toggle-btn {
      font-size: 20px;
      cursor: pointer;
    }
    .navbar .logout-btn form {
      display: inline;
    }
    .navbar .logout-btn button {
      background: #dc3545;
      color: #fff;
      border: none;
      padding: 6px 12px;
      border-radius: 4px;
      cursor: pointer;
      font-size: 14px;
    }
    .content-area {
      padding: 20px;
      overflow-y: auto;
      flex: 1;
    }
    .footer {
      background: #fff;
      padding: 10px;
      text-align: center;
      font-size: 14px;
      color: #666;
      border-top: 1px solid #ddd;
    }
    .sidebar-nav ul {
      padding: 0!important;
    }
    .sidebar-nav ul li {
      width: 104%;
    }

    .sidebar-nav ul li a {
      color: #fff; 
      text-decoration: none; 
      font-weight: 500;
      padding: 10px;
      display: block;
    }

    .sidebar-nav ul li a.active{
      background: #fff;
      border-radius: 0 20px 20px 0;
    }

    .sidebar-nav ul li a:hover {
      background: #fff;
    }


    .sidebar-nav ul li a.active, .sidebar-nav ul li a:hover {
      color: #000;
    }

  </style>
  @stack('styles')
</head>
<body>
<div class="admin-wrapper">
  @include('layouts.partials.sidebar')
  <div class="main-content">
    <div class="navbar">
      <div class="toggle-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
      </div>
      <div class="logout-btn">
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit"><i class="fas fa-sign-out-alt"></i> Logout</button>
        </form>
      </div>
    </div>
    <div class="content-area">
      @yield('content')
    </div>
    <div class="footer">
      &copy; {{ date('Y') }} Landlord/Tenant Portal. All rights reserved.
    </div>
  </div>
</div>
<script>
  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
  }
</script>
@stack('scripts')
</body>
</html>
