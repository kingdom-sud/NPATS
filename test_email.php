<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/email_config.php';

$config = test_email_config();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Email Configuration Test - NPATS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />
  <link rel="stylesheet" href="<?= APP_BASE ?>/css/styles.css?v=1" />
</head>
<body>
  <div class="container py-4">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8">
        <div class="glass p-4">
          <h3 class="mb-4">Email Configuration Test</h3>
          
          <div class="alert <?= $config['configured'] ? 'alert-success' : 'alert-warning' ?>">
            <h5 class="alert-heading">
              <?= $config['configured'] ? 'Email Configured' : 'Email Not Configured' ?>
            </h5>
            <p class="mb-0">
              Current method: <strong><?= e($config['method']) ?></strong>
            </p>
          </div>

          <div class="card">
            <div class="card-header">
              <h5 class="mb-0">Configuration Details</h5>
            </div>
            <div class="card-body">
              <table class="table table-striped">
                <?php foreach ($config['details'] as $key => $value): ?>
                  <tr>
                    <td><?= e(ucfirst(str_replace('_', ' ', $key))) ?></td>
                    <td><?= e((string)$value) ?></td>
                  </tr>
                <?php endforeach; ?>
              </table>
            </div>
          </div>

          <?php if (!$config['configured']): ?>
            <div class="mt-4">
              <h5>Setup Instructions</h5>
              <div class="accordion" id="setupAccordion">
                <div class="accordion-item">
                  <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gmailSetup">
                      Gmail Setup (Recommended)
                    </button>
                  </h2>
                  <div id="gmailSetup" class="accordion-collapse collapse" data-bs-parent="#setupAccordion">
                    <div class="accordion-body">
                      <ol>
                        <li>Enable 2-factor authentication on your Gmail account</li>
                        <li>Generate an App Password: <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
                        <li>Edit <code>includes/email_config.php</code></li>
                        <li>Uncomment and configure these lines:</li>
                        <pre class="bg-light p-2 mt-2"><code>define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_FROM_EMAIL', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'NPATS System');</code></pre>
                      </ol>
                    </div>
                  </div>
                </div>

                <div class="accordion-item">
                  <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mailtrapSetup">
                      Mailtrap.io (Development)
                    </button>
                  </h2>
                  <div id="mailtrapSetup" class="accordion-collapse collapse" data-bs-parent="#setupAccordion">
                    <div class="accordion-body">
                      <ol>
                        <li>Sign up for <a href="https://mailtrap.io" target="_blank">Mailtrap.io</a></li>
                        <li>Create a new inbox</li>
                        <li>Copy SMTP credentials</li>
                        <li>Edit <code>includes/email_config.php</code></li>
                        <li>Configure with Mailtrap settings</li>
                      </ol>
                    </div>
                  </div>
                </div>

                <div class="accordion-item">
                  <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#phpmailSetup">
                      PHP mail() Function
                    </button>
                  </h2>
                  <div id="phpmailSetup" class="accordion-collapse collapse" data-bs-parent="#setupAccordion">
                    <div class="accordion-body">
                      <p>For local development, you can use PHP's built-in mail() function, but it requires:</p>
                      <ul>
                        <li>A local mail server (like Mercury Mail in XAMPP)</li>
                        <li>Proper PHP configuration in <code>php.ini</code></li>
                        <li>This method is less reliable than SMTP</li>
                      </ul>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <div class="mt-4">
            <a href="<?= APP_BASE ?>/register.php" class="btn btn-primary">Test Registration</a>
            <a href="<?= APP_BASE ?>/forgot-password.php" class="btn btn-outline-primary">Test Password Reset</a>
            <a href="<?= APP_BASE ?>/login.php" class="btn btn-secondary">Back to Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
