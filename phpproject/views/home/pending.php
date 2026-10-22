<?php
$pageTitle = 'Account Approval Pending';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BGL Capital | Verification In Progress</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/style.css" rel="stylesheet">
  <link href="/dashboard.css" rel="stylesheet">
</head>
<body class="auth-page-body d-flex align-items-center justify-content-center" style="min-height: 100vh;">

  <div class="auth-card-centered glass-card text-center p-5 fade-up" style="max-width: 580px; width: 90%;">
    
    <div class="mb-4">
      <div class="spinner-grow text-warning" role="status" style="width: 3.5rem; height: 3.5rem;">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>
    
    <h2 class="auth-title mb-3">Verification Pending</h2>
    <p class="text-white-50 mb-4" style="font-size: 1.05rem; line-height: 1.6;">
      Thank you for submitting your identity verification documents! Our compliance team is currently reviewing your account information.
    </p>

    <div class="p-3 mb-4 text-start" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px;">
      <div class="d-flex align-items-center mb-2">
        <i class="bi bi-check-circle-fill text-success me-2"></i>
        <span class="text-white">Email Address Confirmed</span>
      </div>
      <div class="d-flex align-items-center mb-2">
        <i class="bi bi-check-circle-fill text-success me-2"></i>
        <span class="text-white">KYC Profile Submitted</span>
      </div>
      <div class="d-flex align-items-center mb-2">
        <i class="bi bi-check-circle-fill text-success me-2"></i>
        <span class="text-white">Identity Documents Uploaded</span>
      </div>
      <div class="d-flex align-items-center">
        <i class="bi bi-clock-history text-warning me-2"></i>
        <span class="text-warning">Operations Team Review (Automatic Polling Active)</span>
      </div>
    </div>

    <p class="text-white-50 small mb-4">
      This page will automatically refresh as soon as your account is approved. You may also log back in at any time.
    </p>

    <div class="d-flex gap-3 justify-content-center">
      <button class="btn btn-pill btn-pill-danger px-4" onclick="checkStatus()">
        <i class="bi bi-arrow-clockwise me-1"></i> Check Now
      </button>
      <a href="/auth/logout" class="btn btn-outline-light px-4" style="border-radius: 50px;">Sign Out</a>
    </div>

  </div>

  <script>
    function checkStatus() {
      fetch('/auth/check-approval', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(response => response.json())
      .then(data => {
        if (data.result === true) {
          window.location.href = '/home/dashboard';
        }
      })
      .catch(err => console.error(err));
    }

    // Auto-poll every 5 seconds
    setInterval(checkStatus, 5000);
  </script>
</body>
</html>
