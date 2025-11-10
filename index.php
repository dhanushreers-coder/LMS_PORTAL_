<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>LMS Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-family: "Segoe UI", sans-serif;
      background-color: #f8f9fa;
    }

    /* Navbar */
    .navbar {
      background: white;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .navbar-brand {
      font-weight: 700;
      color: #0d47a1 !important;
    }
    .nav-link {
      color: #333 !important;
      font-weight: 500;
    }
    .nav-link:hover {
      color: #0d47a1 !important;
    }
    .btn-login {
      background-color: #0d47a1;
      color: white;
      border-radius: 20px;
      padding: 6px 18px;
      font-weight: 500;
    }
    .btn-login:hover {
      background-color: #083b85;
      color: white;
    }

    /* Hero Section */
    .hero {
      background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), 
                  url('assets/college-bg.jpg') center/cover no-repeat;
      color: white;
      text-align: center;
      padding: 120px 20px;
    }
    .hero h1 {
      font-size: 3rem;
      font-weight: 700;
    }
    .hero span {
      color: #ff9800;
    }
    .hero p {
      font-size: 1.1rem;
      margin-top: 10px;
    }

    .hero .btn-primary {
      background-color: #0d47a1;
      border: none;
      border-radius: 25px;
      padding: 10px 25px;
      margin-top: 15px;
    }
    .hero .btn-primary:hover {
      background-color: #083b85;
    }

    /* Features */
    .features {
      padding: 80px 0;
      text-align: center;
    }
    .features h2 {
      font-weight: 700;
      margin-bottom: 15px;
    }
    .features p {
      color: #666;
      margin-bottom: 40px;
    }

    .feature-card {
      background: white;
      border-radius: 15px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.05);
      padding: 30px 20px;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      align-items: center;
      text-align: center;
      min-height: 280px;
    }
    .feature-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 6px 15px rgba(0,0,0,0.1);
    }
    .feature-card i {
      font-size: 2.5rem;
      color: #0d47a1;
      margin-bottom: 10px;
    }

    /* About */
    .about {
      padding: 80px 0;
      background: #fff;
    }
    .about img {
        border-radius: 12px;
        width: 60%;                 /* Shrinks the image to 80% of its column width */
        height: 60%;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        display: block;
        margin: 0 auto;             /* Centers the image nicely */
        transition: transform 0.3s ease;
        }
    .about img:hover {
        transform: scale(1.03);     /* Adds a soft zoom on hover (optional) */
      }

    footer {
      background: #0d47a1;
      color: white;
      text-align: center;
      padding: 15px 0;
      font-size: 0.9rem;
      margin-top: 50px;
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container">
    <a class="navbar-brand" href="#"><h4><i class="bi bi-mortarboard-fill"></i> LMS Portal</h4></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
        <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
      </ul>
      <a href="login.php" class="btn btn-login ms-3">Login</a>
    </div>
  </div>
</nav>

<!-- Hero -->
<section class="hero">
  <div class="container">
    <h1>Welcome to the <span>LMS PORTAL</span></h1>
    <p>Empowering education through technology. Connecting students and faculty for a brighter future.</p>
    <a href="login.php" class="btn btn-primary">Get Started</a>
  </div>
</section>

<!-- Features -->
<section id="features" class="features container">
  <h2>Everything You Need in One Place</h2>
  <p>Our LMS is designed to streamline learning and teaching, making education more accessible and efficient.</p>
  <div class="row g-4 align-items-stretch">
    <div class="col-md-3 col-sm-6">
      <div class="feature-card">
        <i class="bi bi-people"></i>
        <h5 class="fw-bold mt-3">Unified Platform</h5>
        <p>Manage students, faculty, and academic activities seamlessly in one system.</p>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="feature-card">
        <i class="bi bi-journal-text"></i>
        <h5 class="fw-bold mt-3">Course Management</h5>
        <p>Upload and organize course materials easily for students to access anytime.</p>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="feature-card">
        <i class="bi bi-file-earmark-check"></i>
        <h5 class="fw-bold mt-3">Assignments</h5>
        <p>Faculty can upload assignments for students to view and download.</p>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="feature-card">
        <i class="bi bi-chat-dots"></i>
        <h5 class="fw-bold mt-3">Real-time Communication</h5>
        <p>Stay updated with announcements and instant communication.</p>
      </div>
    </div>
  </div>
</section>

<!-- About -->
<section id="about" class="about">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-md-6">
        <h3 class="fw-bold mb-3">About LMS Portal</h3>
        <p>LMS Portal is a modern Learning Management System built to meet the needs of educational institutions. 
        Our goal is to enhance the learning experience for students and simplify management for faculty.</p>
        <p>With tools for course management, assignments, and communication, LMS Portal unifies all academic needs into one cohesive environment.</p>
      </div>
      <div class="col-md-6">
        <img src="assets/image.jpg" alt="About LMS">
      </div>
    </div>
  </div>
</section>

<footer>
  
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
