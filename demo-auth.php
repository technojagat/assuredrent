<?php
/**
 * AssuredRent - Modern Redesigned Login & Register Demo Showcase
 * Built around the exact public/images/logo.png asset and color system:
 * - Brand Navy: #1C2E4A (from "ASSURED" & shield structure)
 * - Brand Teal: #00CEA8 / #00D2B4 (from "RENT", "Smarter", "Safer")
 * - Backgrounds: Crisp White (#FFFFFF) & Soft Ice Slate (#F8FAFC / #F1F5F9)
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AssuredRent - Portal Redesign Demo</title>
  <link rel="icon" href="public/images/favicon.png">
  
  <!-- Modern Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <style>
    :root {
      /* Official Colors derived from logo.png */
      --brand-navy: #1C2E4A;
      --brand-navy-dark: #132136;
      --brand-navy-light: #2A4368;
      
      --brand-teal: #00CEA8;
      --brand-teal-dark: #00B894;
      --brand-teal-light: #E6FAF6;
      --brand-teal-glow: rgba(0, 206, 168, 0.25);

      --bg-white: #FFFFFF;
      --bg-slate: #F8FAFC;
      --bg-slate-card: #F1F5F9;
      --border-color: #E2E8F0;
      --border-focus: #00CEA8;

      --text-main: #1C2E4A;
      --text-muted: #64748B;
      --text-light: #94A3B8;

      --radius-sm: 8px;
      --radius-md: 12px;
      --radius-lg: 20px;
      --radius-full: 9999px;

      --shadow-subtle: 0 4px 20px -2px rgba(28, 46, 74, 0.06);
      --shadow-card: 0 16px 40px -8px rgba(28, 46, 74, 0.12);
      --shadow-teal-btn: 0 8px 20px -4px rgba(0, 206, 168, 0.4);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: #F4F7FB;
      color: var(--text-main);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      -webkit-font-smoothing: antialiased;
    }

    /* Top Demo Control Header */
    .demo-toolbar {
      background: var(--brand-navy);
      color: #FFFFFF;
      padding: 10px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      position: sticky;
      top: 0;
      z-index: 1000;
      box-shadow: 0 2px 12px rgba(19, 33, 54, 0.25);
    }

    .demo-brand-tag {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      font-weight: 700;
      color: var(--brand-teal);
      background: rgba(0, 206, 168, 0.15);
      padding: 5px 12px;
      border-radius: var(--radius-full);
      border: 1px solid rgba(0, 206, 168, 0.35);
    }

    .pulse-dot {
      width: 8px;
      height: 8px;
      background: var(--brand-teal);
      border-radius: 50%;
      box-shadow: 0 0 8px var(--brand-teal);
      animation: pulse 1.8s infinite;
    }

    @keyframes pulse {
      0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 206, 168, 0.7); }
      70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(0, 206, 168, 0); }
      100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 206, 168, 0); }
    }

    .demo-view-nav {
      display: flex;
      align-items: center;
      gap: 6px;
      background: rgba(255, 255, 255, 0.08);
      padding: 4px;
      border-radius: 10px;
    }

    .demo-nav-btn {
      background: transparent;
      border: none;
      color: #CBD5E1;
      font-family: inherit;
      font-size: 13px;
      font-weight: 600;
      padding: 6px 14px;
      border-radius: 7px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s ease;
    }

    .demo-nav-btn:hover {
      color: #FFFFFF;
      background: rgba(255, 255, 255, 0.1);
    }

    .demo-nav-btn.active {
      background: var(--brand-teal);
      color: var(--brand-navy);
      font-weight: 700;
    }

    /* Main Auth Container */
    .auth-main-wrapper {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 20px;
    }

    .auth-card-container {
      width: 100%;
      max-width: 1120px;
      background: var(--bg-white);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-card);
      border: 1px solid var(--border-color);
      display: flex;
      overflow: hidden;
      min-height: 640px;
    }

    /* Left Hero / Brand Panel */
    .auth-left-showcase {
      flex: 1;
      background: linear-gradient(160deg, #F8FAFC 0%, #EEF4F8 100%);
      border-right: 1px solid var(--border-color);
      padding: 48px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      overflow: hidden;
    }

    /* Decorative Background Accents */
    .decor-circle-1 {
      position: absolute;
      top: -80px;
      right: -80px;
      width: 280px;
      height: 280px;
      background: radial-gradient(circle, rgba(0, 206, 168, 0.12) 0%, rgba(0, 206, 168, 0) 70%);
      border-radius: 50%;
      pointer-events: none;
    }

    .decor-circle-2 {
      position: absolute;
      bottom: -100px;
      left: -100px;
      width: 320px;
      height: 320px;
      background: radial-gradient(circle, rgba(28, 46, 74, 0.08) 0%, rgba(28, 46, 74, 0) 70%);
      border-radius: 50%;
      pointer-events: none;
    }

    .brand-logo-img {
      max-width: 240px;
      height: auto;
      display: block;
      margin-bottom: 24px;
    }

    .hero-badge-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      font-weight: 700;
      color: var(--brand-navy);
      background: var(--brand-teal-light);
      border: 1px solid rgba(0, 206, 168, 0.4);
      padding: 5px 12px;
      border-radius: var(--radius-full);
      margin-bottom: 16px;
    }

    .hero-heading {
      font-size: 32px;
      font-weight: 800;
      line-height: 1.25;
      color: var(--brand-navy);
      letter-spacing: -0.5px;
      margin-bottom: 14px;
    }

    .hero-heading span.teal-text {
      color: var(--brand-teal);
    }

    .hero-lead-text {
      font-size: 14px;
      color: var(--text-muted);
      line-height: 1.6;
      margin-bottom: 32px;
    }

    /* Trust Feature List */
    .hero-features {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .feature-item {
      display: flex;
      align-items: flex-start;
      gap: 14px;
      background: #FFFFFF;
      border: 1px solid var(--border-color);
      padding: 14px 16px;
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-subtle);
      transition: all 0.25s ease;
    }

    .feature-item:hover {
      border-color: var(--brand-teal);
      transform: translateY(-2px);
    }

    .feature-icon {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      background: var(--brand-teal-light);
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      flex-shrink: 0;
    }

    .feature-item h5 {
      font-size: 14px;
      font-weight: 700;
      color: var(--brand-navy);
      margin-bottom: 2px;
    }

    .feature-item p {
      font-size: 12px;
      color: var(--text-muted);
      line-height: 1.4;
    }

    .hero-footer-trust {
      border-top: 1px solid var(--border-color);
      padding-top: 20px;
      margin-top: 30px;
      display: flex;
      align-items: center;
      gap: 18px;
      font-size: 12px;
      color: var(--text-muted);
      font-weight: 600;
    }

    .hero-footer-trust i {
      color: var(--brand-teal);
      margin-right: 4px;
    }

    /* Right Form Area */
    .auth-right-form {
      flex: 1.15;
      padding: 48px 56px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      overflow-y: auto;
    }

    .form-content-box {
      width: 100%;
      max-width: 480px;
      margin: 0 auto;
      animation: fadeIn 0.3s ease-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Header for forms */
    .form-header-area {
      margin-bottom: 26px;
    }

    .form-mobile-logo {
      display: none;
      margin-bottom: 18px;
    }

    .form-header-area h2 {
      font-size: 26px;
      font-weight: 800;
      color: var(--brand-navy);
      letter-spacing: -0.4px;
      margin-bottom: 6px;
    }

    .form-header-area p {
      font-size: 14px;
      color: var(--text-muted);
      line-height: 1.5;
    }

    /* Form Inputs */
    .form-field {
      margin-bottom: 18px;
      position: relative;
    }

    .field-label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: var(--brand-navy);
      margin-bottom: 6px;
    }

    .input-control-box {
      position: relative;
      display: flex;
      align-items: center;
    }

    .input-control-box i.field-icon {
      position: absolute;
      left: 16px;
      color: var(--text-light);
      font-size: 15px;
      pointer-events: none;
      transition: color 0.2s;
    }

    .form-input-text {
      width: 100%;
      height: 48px;
      padding: 0 16px 0 46px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 500;
      color: var(--brand-navy);
      background: var(--bg-slate);
      border: 1.5px solid var(--border-color);
      border-radius: var(--radius-md);
      outline: none;
      transition: all 0.2s ease;
    }

    .form-input-text::placeholder {
      color: var(--text-light);
      font-weight: 400;
    }

    .form-input-text:focus {
      background: #FFFFFF;
      border-color: var(--brand-teal);
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .input-control-box:focus-within i.field-icon {
      color: var(--brand-teal);
    }

    select.form-input-text {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748B'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 14px center;
      background-size: 18px;
      padding-right: 42px;
      cursor: pointer;
    }

    /* Role Switcher Cards */
    .role-grid-selector {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 20px;
    }

    .role-choice-card {
      border: 2px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 14px;
      cursor: pointer;
      background: var(--bg-slate);
      transition: all 0.2s ease;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .role-choice-card:hover {
      border-color: var(--brand-teal);
      background: #FFFFFF;
    }

    .role-choice-card.selected {
      border-color: var(--brand-teal);
      background: var(--brand-teal-light);
      box-shadow: 0 0 0 3px var(--brand-teal-glow);
    }

    .role-choice-card input[type="radio"] {
      position: absolute;
      opacity: 0;
    }

    .role-header-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .role-badge-icon {
      width: 32px;
      height: 32px;
      border-radius: 6px;
      background: #FFFFFF;
      border: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--brand-navy);
      font-size: 14px;
    }

    .role-choice-card.selected .role-badge-icon {
      background: var(--brand-navy);
      color: var(--brand-teal);
      border-color: var(--brand-navy);
    }

    .role-check-radio {
      width: 18px;
      height: 18px;
      border-radius: 50%;
      border: 2px solid var(--border-color);
      display: flex;
      align-items: center;
      justify-content: center;
      color: transparent;
      font-size: 9px;
    }

    .role-choice-card.selected .role-check-radio {
      background: var(--brand-teal);
      border-color: var(--brand-teal);
      color: #FFFFFF;
    }

    .role-title {
      font-size: 14px;
      font-weight: 700;
      color: var(--brand-navy);
    }

    .role-desc {
      font-size: 11.5px;
      color: var(--text-muted);
      line-height: 1.3;
    }

    /* Grids */
    .grid-2-col {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    .grid-3-col {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 12px;
    }

    /* Canada Post Autocomplete Search */
    .autocomplete-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 11px;
      font-weight: 600;
      color: var(--brand-navy);
      background: var(--brand-teal-light);
      border: 1px solid rgba(0, 206, 168, 0.4);
      padding: 2px 7px;
      border-radius: 4px;
      margin-left: 6px;
    }

    .sugg-box {
      position: absolute;
      top: 100%;
      left: 0;
      right: 0;
      background: #FFFFFF;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      box-shadow: 0 10px 25px rgba(28, 46, 74, 0.12);
      z-index: 100;
      margin-top: 4px;
      display: none;
    }

    .sugg-item {
      padding: 10px 14px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid var(--bg-slate);
      font-size: 13px;
      transition: background 0.15s;
    }

    .sugg-item:hover {
      background: var(--brand-teal-light);
    }

    .sugg-item:last-child {
      border-bottom: none;
    }

    /* Checkbox & Terms */
    .terms-row {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin: 18px 0;
      font-size: 13px;
      color: var(--text-muted);
      line-height: 1.45;
    }

    .checkbox-styled {
      width: 18px;
      height: 18px;
      border: 2px solid var(--border-color);
      border-radius: 4px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: transparent;
      cursor: pointer;
      transition: all 0.15s;
      flex-shrink: 0;
      margin-top: 1px;
    }

    .checkbox-styled.checked {
      background: var(--brand-teal);
      border-color: var(--brand-teal);
      color: #FFFFFF;
    }

    .terms-anchor {
      color: var(--brand-navy);
      font-weight: 700;
      text-decoration: underline;
      cursor: pointer;
    }

    .terms-anchor:hover {
      color: var(--brand-teal);
    }

    /* Primary Action Buttons */
    .btn-submit-action {
      width: 100%;
      height: 48px;
      background: var(--brand-teal);
      color: var(--brand-navy);
      border: none;
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 15px;
      font-weight: 800;
      letter-spacing: 0.3px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      cursor: pointer;
      box-shadow: var(--shadow-teal-btn);
      transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .btn-submit-action:hover {
      background: var(--brand-teal-dark);
      color: #FFFFFF;
      transform: translateY(-2px);
      box-shadow: 0 10px 24px -4px rgba(0, 206, 168, 0.5);
    }

    .btn-submit-action:active {
      transform: translateY(0);
    }

    /* Footer Navigation Link */
    .auth-bottom-switch {
      margin-top: 22px;
      text-align: center;
      font-size: 14px;
      color: var(--text-muted);
    }

    .auth-bottom-switch a {
      color: var(--brand-navy);
      font-weight: 800;
      text-decoration: none;
      margin-left: 4px;
    }

    .auth-bottom-switch a:hover {
      color: var(--brand-teal);
      text-decoration: underline;
    }

    /* OTP Boxes */
    .otp-grid-wrap {
      display: flex;
      justify-content: center;
      gap: 10px;
      margin: 22px 0 14px 0;
    }

    .otp-box-cell {
      width: 50px;
      height: 54px;
      font-size: 22px;
      font-weight: 800;
      text-align: center;
      border: 2px solid var(--border-color);
      border-radius: var(--radius-md);
      background: var(--bg-slate);
      color: var(--brand-navy);
      outline: none;
      transition: all 0.2s;
    }

    .otp-box-cell:focus {
      border-color: var(--brand-teal);
      background: #FFFFFF;
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .otp-timer-info {
      text-align: center;
      font-size: 13px;
      color: var(--text-muted);
      margin-bottom: 22px;
    }

    .timer-sec {
      font-weight: 700;
      color: #E11D48;
    }

    /* Step Progress for Multi-step Register */
    .step-tracker-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      position: relative;
    }

    .step-track-line {
      position: absolute;
      top: 15px;
      left: 24px;
      right: 24px;
      height: 2px;
      background: var(--border-color);
      z-index: 1;
    }

    .step-track-fill {
      height: 100%;
      background: var(--brand-teal);
      transition: width 0.3s;
    }

    .step-node {
      position: relative;
      z-index: 2;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
    }

    .step-circle-num {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background: #FFFFFF;
      border: 2px solid var(--border-color);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: 700;
      color: var(--text-muted);
    }

    .step-node.active .step-circle-num {
      border-color: var(--brand-teal);
      background: var(--brand-teal);
      color: var(--brand-navy);
      box-shadow: 0 0 0 3px var(--brand-teal-glow);
    }

    .step-node.completed .step-circle-num {
      border-color: var(--brand-navy);
      background: var(--brand-navy);
      color: var(--brand-teal);
    }

    .step-text-title {
      font-size: 11px;
      font-weight: 600;
      color: var(--text-muted);
    }

    .step-node.active .step-text-title {
      color: var(--brand-navy);
      font-weight: 800;
    }

    /* Modal Backdrop & Window */
    .modal-backdrop-layer {
      position: fixed;
      inset: 0;
      background: rgba(19, 33, 54, 0.65);
      backdrop-filter: blur(4px);
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .modal-backdrop-layer.active {
      display: flex;
    }

    .modal-popup-box {
      width: 100%;
      max-width: 620px;
      background: #FFFFFF;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-card);
      overflow: hidden;
      display: flex;
      flex-direction: column;
      max-height: 85vh;
    }

    .modal-top-bar {
      padding: 18px 24px;
      border-bottom: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: var(--bg-slate);
    }

    .modal-top-bar h3 {
      font-size: 17px;
      font-weight: 800;
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .modal-top-bar h3 i {
      color: var(--brand-teal);
    }

    .modal-close-icon {
      background: transparent;
      border: none;
      font-size: 20px;
      color: var(--text-muted);
      cursor: pointer;
    }

    .modal-scroll-area {
      padding: 22px 24px;
      overflow-y: auto;
      font-size: 13.5px;
      line-height: 1.6;
      color: var(--text-main);
    }

    .modal-scroll-area ol {
      padding-left: 20px;
    }

    .modal-scroll-area li {
      margin-bottom: 14px;
    }

    .modal-scroll-area strong {
      color: var(--brand-navy);
      display: block;
      margin-bottom: 2px;
    }

    .modal-bottom-actions {
      padding: 16px 24px;
      border-top: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 10px;
      background: var(--bg-slate);
    }

    .btn-modal-back {
      padding: 9px 16px;
      border-radius: var(--radius-md);
      font-size: 13.5px;
      font-weight: 600;
      color: var(--text-muted);
      background: transparent;
      border: 1px solid var(--border-color);
      cursor: pointer;
    }

    .btn-modal-ok {
      padding: 9px 20px;
      border-radius: var(--radius-md);
      font-size: 13.5px;
      font-weight: 700;
      color: var(--brand-navy);
      background: var(--brand-teal);
      border: none;
      cursor: pointer;
    }

    /* Responsive */
    @media (max-width: 960px) {
      .auth-card-container {
        flex-direction: column;
      }
      .auth-left-showcase {
        padding: 36px 30px;
      }
      .auth-right-form {
        padding: 36px 30px;
      }
    }

    @media (max-width: 640px) {
      .auth-left-showcase {
        display: none;
      }
      .form-mobile-logo {
        display: block;
      }
      .auth-right-form {
        padding: 28px 20px;
      }
      .grid-2-col, .grid-3-col, .role-grid-selector {
        grid-template-columns: 1fr;
      }
      .demo-toolbar {
        padding: 8px 14px;
      }
      .demo-view-nav {
        width: 100%;
        overflow-x: auto;
      }
    }
  </style>
</head>
<body>

  <!-- Top Demo Switcher Toolbar -->
  <header class="demo-toolbar">
    <div class="demo-brand-tag">
      <span class="pulse-dot"></span>
      AssuredRent Redesign (logo.png)
    </div>

    <!-- Quick Navigation to Preview Each Screen -->
    <nav class="demo-view-nav" aria-label="Demo Views">
      <button class="demo-nav-btn active" onclick="switchView('login-email')">
        <i class="fas fa-sign-in-alt"></i> Login (Email)
      </button>
      <button class="demo-nav-btn" onclick="switchView('login-otp')">
        <i class="fas fa-shield-alt"></i> Login (OTP)
      </button>
      <button class="demo-nav-btn" onclick="switchView('register-step1')">
        <i class="fas fa-user-plus"></i> Register (Step 1)
      </button>
      <button class="demo-nav-btn" onclick="switchView('register-step2')">
        <i class="fas fa-mobile-alt"></i> Register (OTP)
      </button>
      <button class="demo-nav-btn" onclick="switchView('register-step3')">
        <i class="fas fa-id-card"></i> Register (Step 3)
      </button>
    </nav>
  </header>

  <!-- Main Split-Screen Container -->
  <main class="auth-main-wrapper">
    <div class="auth-card-container">
      
      <!-- Left Hero Panel Featuring Official logo.png Asset -->
      <section class="auth-left-showcase">
        <div class="decor-circle-1"></div>
        <div class="decor-circle-2"></div>

        <div>
          <!-- Official logo.png directly loaded -->
          <img src="public/images/logo.png" alt="AssuredRent Logo" class="brand-logo-img">
          
          <div class="hero-badge-pill">
            <i class="fas fa-shield-check" style="color:var(--brand-teal);"></i> Canada’s Trusted Rental Screening
          </div>

          <h1 class="hero-heading">
            Rent <span class="teal-text">Smarter.</span><br/>
            Rent <span class="teal-text">Safer.</span>
          </h1>

          <p class="hero-lead-text">
            High-trust rental screening and management platform. Powered by Canadian tenancy records, instant identity verification, and automated background checks.
          </p>

          <!-- Core Feature Pillars -->
          <div class="hero-features">
            <div class="feature-item">
              <div class="feature-icon">
                <i class="fas fa-bolt"></i>
              </div>
              <div>
                <h5>Instant Passwordless OTP</h5>
                <p>Fast, high-security email authentication without cumbersome passwords.</p>
              </div>
            </div>

            <div class="feature-item">
              <div class="feature-icon">
                <i class="fas fa-map-marked-alt"></i>
              </div>
              <div>
                <h5>Canada Post Autocomplete</h5>
                <p>Validated Canadian address lookup for accurate tenancy agreements.</p>
              </div>
            </div>

            <div class="feature-item">
              <div class="feature-icon">
                <i class="fas fa-balance-scale"></i>
              </div>
              <div>
                <h5>PIPEDA &amp; LTB Compliant</h5>
                <p>Secure, lawful background checks designed specifically for Canadian landlords &amp; tenants.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="hero-footer-trust">
          <span><i class="fas fa-lock"></i> 256-Bit SSL</span>
          <span><i class="fas fa-check-circle"></i> PIPEDA Compliant</span>
          <span><i class="fas fa-flag"></i> Canadian Platform</span>
        </div>
      </section>

      <!-- Right Form Container -->
      <section class="auth-right-form">
        
        <!-- ============================================== -->
        <!-- VIEW 1: LOGIN (EMAIL STEP)                    -->
        <!-- ============================================== -->
        <div id="view-login-email" class="form-content-box">
          <div class="form-mobile-logo">
            <img src="public/images/logo.png" alt="AssuredRent Logo" style="max-width: 180px;">
          </div>

          <div class="form-header-area">
            <h2>Welcome Back</h2>
            <p>Enter your email to receive a 6-digit one-time access code.</p>
          </div>

          <form id="loginForm" onsubmit="event.preventDefault(); switchView('login-otp');">
            <div class="form-field">
              <label class="field-label" for="user_login_email">Email Address</label>
              <div class="input-control-box">
                <input type="email" id="user_login_email" class="form-input-text" placeholder="name@example.com" value="landlord@assuredrent.ca" required autofocus>
                <i class="fas fa-envelope field-icon"></i>
              </div>
            </div>

            <div class="terms-row">
              <div class="checkbox-styled checked" id="loginTermsCb" onclick="toggleCheckbox('loginTermsCb')">
                <i class="fas fa-check"></i>
              </div>
              <div>
                I agree and accept the <a href="javascript:void(0)" class="terms-anchor" onclick="openModal('loginTermsCb')">Terms &amp; Conditions</a>.
              </div>
            </div>

            <button type="submit" class="btn-submit-action">
              <span>Send OTP Code</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </form>

          <div class="auth-bottom-switch">
            Don’t have an account? 
            <a href="javascript:void(0)" onclick="switchView('register-step1')">Register here</a>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 2: LOGIN (OTP VERIFICATION STEP)         -->
        <!-- ============================================== -->
        <div id="view-login-otp" class="form-content-box" style="display:none;">
          <div class="form-mobile-logo">
            <img src="public/images/logo.png" alt="AssuredRent Logo" style="max-width: 180px;">
          </div>

          <div class="form-header-area">
            <h2>Verify Login Code</h2>
            <p>Enter the 6-digit OTP code sent to <strong style="color:var(--brand-navy);">landlord@assuredrent.ca</strong></p>
          </div>

          <form id="loginOtpForm" onsubmit="event.preventDefault(); alert('Logged in successfully!');">
            <div class="otp-grid-wrap">
              <input type="text" maxlength="1" class="otp-box-cell" value="3" autofocus oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="8" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="1" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="9" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="" oninput="autoAdvance(this)">
            </div>

            <div class="otp-timer-info">
              Didn't receive code? Resend in <span class="timer-sec" id="timerCount">00:45</span>
            </div>

            <button type="submit" class="btn-submit-action">
              <span>Verify &amp; Sign In</span>
              <i class="fas fa-check-circle"></i>
            </button>
          </form>

          <div class="auth-bottom-switch">
            Entered incorrect email? 
            <a href="javascript:void(0)" onclick="switchView('login-email')">Change email</a>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 3: REGISTER (STEP 1 - ROLE & CONTACT)    -->
        <!-- ============================================== -->
        <div id="view-register-step1" class="form-content-box" style="display:none;">
          
          <!-- Step Indicator -->
          <div class="step-tracker-bar">
            <div class="step-track-line">
              <div class="step-track-fill" style="width: 25%;"></div>
            </div>
            <div class="step-node active">
              <div class="step-circle-num">1</div>
              <div class="step-text-title">Role &amp; Contact</div>
            </div>
            <div class="step-node">
              <div class="step-circle-num">2</div>
              <div class="step-text-title">OTP Verify</div>
            </div>
            <div class="step-node">
              <div class="step-circle-num">3</div>
              <div class="step-text-title">Profile</div>
            </div>
          </div>

          <div class="form-header-area">
            <h2>Create an Account</h2>
            <p>Select your account type and provide your contact details.</p>
          </div>

          <form id="regStep1Form" onsubmit="event.preventDefault(); switchView('register-step2');">
            
            <label class="field-label">I am registering as a:</label>
            <div class="role-grid-selector">
              <div class="role-choice-card selected" id="cardLandlord" onclick="pickRole('landlord')">
                <input type="radio" name="user_role" value="landlord" checked>
                <div class="role-header-row">
                  <div class="role-badge-icon"><i class="fas fa-building"></i></div>
                  <div class="role-check-radio"><i class="fas fa-check"></i></div>
                </div>
                <div class="role-title">Landlord</div>
                <div class="role-desc">Manage listings, verify applicants &amp; rent.</div>
              </div>

              <div class="role-choice-card" id="cardTenant" onclick="pickRole('tenant')">
                <input type="radio" name="user_role" value="tenant">
                <div class="role-header-row">
                  <div class="role-badge-icon"><i class="fas fa-user-check"></i></div>
                  <div class="role-check-radio"><i class="fas fa-check"></i></div>
                </div>
                <div class="role-title">Tenant</div>
                <div class="role-desc">Apply for homes with verified profile &amp; income.</div>
              </div>
            </div>

            <div class="form-field">
              <label class="field-label" for="reg_email">Email Address</label>
              <div class="input-control-box">
                <input type="email" id="reg_email" class="form-input-text" placeholder="name@domain.ca" required>
                <i class="fas fa-envelope field-icon"></i>
              </div>
            </div>

            <div class="form-field">
              <label class="field-label" for="reg_phone">Mobile Number</label>
              <div class="input-control-box">
                <input type="tel" id="reg_phone" class="form-input-text" placeholder="416-320-0243" maxlength="12" oninput="applyPhoneMask(this)" required>
                <i class="fas fa-phone-alt field-icon"></i>
              </div>
            </div>

            <button type="submit" class="btn-submit-action">
              <span>Continue to Verification</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </form>

          <div class="auth-bottom-switch">
            Already have an account? 
            <a href="javascript:void(0)" onclick="switchView('login-email')">Log In</a>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 4: REGISTER (STEP 2 - OTP VERIFY)        -->
        <!-- ============================================== -->
        <div id="view-register-step2" class="form-content-box" style="display:none;">
          
          <div class="step-tracker-bar">
            <div class="step-track-line">
              <div class="step-track-fill" style="width: 50%;"></div>
            </div>
            <div class="step-node completed">
              <div class="step-circle-num"><i class="fas fa-check"></i></div>
              <div class="step-text-title">Role &amp; Contact</div>
            </div>
            <div class="step-node active">
              <div class="step-circle-num">2</div>
              <div class="step-text-title">OTP Verify</div>
            </div>
            <div class="step-node">
              <div class="step-circle-num">3</div>
              <div class="step-text-title">Profile</div>
            </div>
          </div>

          <div class="form-header-area">
            <h2>Verify Your Email</h2>
            <p>Enter the 6-digit code sent to verify ownership of your email.</p>
          </div>

          <form id="regStep2Form" onsubmit="event.preventDefault(); switchView('register-step3');">
            <div class="otp-grid-wrap">
              <input type="text" maxlength="1" class="otp-box-cell" value="5" autofocus oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="2" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="9" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="4" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="8" oninput="autoAdvance(this)">
              <input type="text" maxlength="1" class="otp-box-cell" value="1" oninput="autoAdvance(this)">
            </div>

            <div class="otp-timer-info">
              Didn't receive code? Resend in <span class="timer-sec">00:50</span>
            </div>

            <button type="submit" class="btn-submit-action">
              <span>Verify &amp; Continue</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </form>

          <div class="auth-bottom-switch">
            Want to edit your email? 
            <a href="javascript:void(0)" onclick="switchView('register-step1')">Back to Step 1</a>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 5: REGISTER (STEP 3 - DETAILS & ADDRESS) -->
        <!-- ============================================== -->
        <div id="view-register-step3" class="form-content-box" style="display:none; max-width: 520px;">
          
          <div class="step-tracker-bar">
            <div class="step-track-line">
              <div class="step-track-fill" style="width: 100%;"></div>
            </div>
            <div class="step-node completed">
              <div class="step-circle-num"><i class="fas fa-check"></i></div>
              <div class="step-text-title">Role &amp; Contact</div>
            </div>
            <div class="step-node completed">
              <div class="step-circle-num"><i class="fas fa-check"></i></div>
              <div class="step-text-title">OTP Verify</div>
            </div>
            <div class="step-node active">
              <div class="step-circle-num">3</div>
              <div class="step-text-title">Profile</div>
            </div>
          </div>

          <div class="form-header-area">
            <h2>Personal &amp; Address Details</h2>
            <p>Complete your registration details for tenancy records.</p>
          </div>

          <form id="regStep3Form" onsubmit="event.preventDefault(); alert('Account registration successful! Welcome to AssuredRent.'); switchView('login-email');">
            
            <!-- Name Row -->
            <div class="grid-3-col">
              <div class="form-field">
                <label class="field-label">First Name *</label>
                <input type="text" class="form-input-text" style="padding-left:14px;" placeholder="First" value="Alex" required>
              </div>
              <div class="form-field">
                <label class="field-label">Middle</label>
                <input type="text" class="form-input-text" style="padding-left:14px;" placeholder="Optional">
              </div>
              <div class="form-field">
                <label class="field-label">Last Name *</label>
                <input type="text" class="form-input-text" style="padding-left:14px;" placeholder="Last" value="Morgan" required>
              </div>
            </div>

            <!-- Canada Post Autocomplete Search -->
            <div class="form-field">
              <label class="field-label">
                Address Lookup
                <span class="autocomplete-badge"><i class="fas fa-map-pin"></i> Canada Post Autocomplete</span>
              </label>
              <div class="input-control-box">
                <input type="text" id="cpSearch" class="form-input-text" placeholder="Start typing address (e.g. 100 King St)..." oninput="showSuggestions(this.value)">
                <i class="fas fa-search field-icon"></i>
              </div>

              <div id="cpDropdown" class="sugg-box">
                <div class="sugg-item" onclick="pickAddress('100', 'King Street West', 'Toronto', 'Ontario', 'M5X 1A9')">
                  <div><strong>100 King Street West</strong> &bull; Toronto, ON M5X 1A9</div>
                  <span style="color:var(--brand-teal); font-weight:700; font-size:11px;">Verified</span>
                </div>
                <div class="sugg-item" onclick="pickAddress('250', 'Yonge Street', 'Toronto', 'Ontario', 'M5B 2L7')">
                  <div><strong>250 Yonge Street</strong> &bull; Toronto, ON M5B 2L7</div>
                  <span style="color:var(--brand-teal); font-weight:700; font-size:11px;">Verified</span>
                </div>
              </div>
            </div>

            <!-- Address Fields -->
            <div class="grid-2-col">
              <div class="form-field">
                <label class="field-label">House / Unit No *</label>
                <input type="text" id="fHouse" class="form-input-text" style="padding-left:14px;" value="100" required>
              </div>
              <div class="form-field">
                <label class="field-label">Street Name *</label>
                <input type="text" id="fStreet" class="form-input-text" style="padding-left:14px;" value="King Street West" required>
              </div>
            </div>

            <div class="grid-3-col">
              <div class="form-field">
                <label class="field-label">Country *</label>
                <select class="form-input-text" style="padding-left:12px;" required>
                  <option value="Canada" selected>Canada</option>
                </select>
              </div>
              <div class="form-field">
                <label class="field-label">Province *</label>
                <select id="fProvince" class="form-input-text" style="padding-left:12px;" required>
                  <option value="Ontario" selected>Ontario</option>
                  <option value="British Columbia">British Columbia</option>
                  <option value="Alberta">Alberta</option>
                </select>
              </div>
              <div class="form-field">
                <label class="field-label">City *</label>
                <input type="text" id="fCity" class="form-input-text" style="padding-left:12px;" value="Toronto" required>
              </div>
            </div>

            <!-- Photo Upload -->
            <div class="form-field">
              <label class="field-label">Profile Picture (Optional)</label>
              <div style="display:flex; align-items:center; gap:12px; background:var(--bg-slate); border:1.5px dashed var(--border-color); border-radius:var(--radius-md); padding:12px 16px;">
                <div style="width:40px; height:40px; border-radius:50%; background:#E2E8F0; display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:18px;">
                  <i class="fas fa-camera"></i>
                </div>
                <div style="flex:1;">
                  <div style="font-size:12.5px; font-weight:700; color:var(--brand-navy);">Upload Photo</div>
                  <div style="font-size:11px; color:var(--text-muted);">PNG, JPG, WEBP</div>
                </div>
                <label class="btn-modal-ok" style="padding:6px 14px; font-size:12px; cursor:pointer;">
                  Browse
                  <input type="file" style="display:none;">
                </label>
              </div>
            </div>

            <!-- Terms -->
            <div class="terms-row">
              <div class="checkbox-styled checked" id="regTermsCb" onclick="toggleCheckbox('regTermsCb')">
                <i class="fas fa-check"></i>
              </div>
              <div>
                I confirm the information is accurate and accept the <a href="javascript:void(0)" class="terms-anchor" onclick="openModal('regTermsCb')">Terms &amp; Conditions</a>.
              </div>
            </div>

            <button type="submit" class="btn-submit-action">
              <span>Complete Registration</span>
              <i class="fas fa-check-double"></i>
            </button>
          </form>

          <div class="auth-bottom-switch">
            Need to change info? 
            <a href="javascript:void(0)" onclick="switchView('register-step1')">Back to Step 1</a>
          </div>
        </div>

      </section>
    </div>
  </main>

  <!-- Legal / Terms Modal -->
  <div id="termsModal" class="modal-backdrop-layer" onclick="if(event.target===this) closeModal()">
    <div class="modal-popup-box">
      <div class="modal-top-bar">
        <h3><i class="fas fa-file-signature"></i> AssuredRent Terms &amp; Compliance</h3>
        <button class="modal-close-icon" onclick="closeModal()">&times;</button>
      </div>
      <div class="modal-scroll-area">
        <ol>
          <li>
            <strong>1. Purpose of the Software</strong>
            <p>This software is provided as a tool to assist landlords and tenants in accessing lawful tenancy verification and LTB public records in Canada. It is not affiliated with or operated on behalf of the LTB or any government authority.</p>
          </li>
          <li>
            <strong>2. User Acknowledgement &amp; Privacy Compliance</strong>
            <p>You agree that any access or verification will strictly comply with PIPEDA and Canadian provincial privacy legislation for legitimate tenancy purposes only.</p>
          </li>
          <li>
            <strong>3. Accuracy &amp; Limitation of Liability</strong>
            <p>Data retrieved from public databases is processed for informational assessment. Users are encouraged to perform standard diligence.</p>
          </li>
        </ol>
      </div>
      <div class="modal-bottom-actions">
        <button type="button" class="btn-modal-back" onclick="closeModal()">Cancel</button>
        <button type="button" class="btn-modal-ok" onclick="acceptModal()">I Agree &amp; Accept</button>
      </div>
    </div>
  </div>

  <!-- Interactive Demo Logic -->
  <script>
    let activeCbId = 'loginTermsCb';

    function switchView(viewId) {
      document.getElementById('view-login-email').style.display = 'none';
      document.getElementById('view-login-otp').style.display = 'none';
      document.getElementById('view-register-step1').style.display = 'none';
      document.getElementById('view-register-step2').style.display = 'none';
      document.getElementById('view-register-step3').style.display = 'none';

      const target = document.getElementById('view-' + viewId);
      if (target) target.style.display = 'block';

      document.querySelectorAll('.demo-nav-btn').forEach(btn => {
        btn.classList.remove('active');
        if (btn.getAttribute('onclick').includes(viewId)) {
          btn.classList.add('active');
        }
      });

      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function pickRole(role) {
      const landlord = document.getElementById('cardLandlord');
      const tenant = document.getElementById('cardTenant');

      if (role === 'landlord') {
        landlord.classList.add('selected');
        tenant.classList.remove('selected');
        landlord.querySelector('input').checked = true;
      } else {
        tenant.classList.add('selected');
        landlord.classList.remove('selected');
        tenant.querySelector('input').checked = true;
      }
    }

    function toggleCheckbox(id) {
      const box = document.getElementById(id);
      if (box) box.classList.toggle('checked');
    }

    function openModal(id) {
      activeCbId = id;
      document.getElementById('termsModal').classList.add('active');
    }

    function closeModal() {
      document.getElementById('termsModal').classList.remove('active');
    }

    function acceptModal() {
      if (activeCbId) {
        const box = document.getElementById(activeCbId);
        if (box) box.classList.add('checked');
      }
      closeModal();
    }

    function autoAdvance(el) {
      if (el.value.length === 1) {
        const next = el.nextElementSibling;
        if (next && next.classList.contains('otp-box-cell')) next.focus();
      }
    }

    function applyPhoneMask(input) {
      let v = input.value.replace(/\D/g, '').slice(0, 10);
      if (v.length > 6) {
        input.value = `${v.slice(0,3)}-${v.slice(3,6)}-${v.slice(6)}`;
      } else if (v.length > 3) {
        input.value = `${v.slice(0,3)}-${v.slice(3)}`;
      } else {
        input.value = v;
      }
    }

    function showSuggestions(val) {
      const drop = document.getElementById('cpDropdown');
      if (val && val.trim().length >= 2) drop.style.display = 'block';
      else drop.style.display = 'none';
    }

    function pickAddress(house, street, city, province, postal) {
      document.getElementById('fHouse').value = house;
      document.getElementById('fStreet').value = street;
      document.getElementById('fCity').value = city;
      document.getElementById('fProvince').value = province;
      document.getElementById('cpSearch').value = `${house} ${street}, ${city}, ${province} ${postal}`;
      document.getElementById('cpDropdown').style.display = 'none';
    }
  </script>
</body>
</html>
