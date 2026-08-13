<?php
require_once __DIR__ . '/includes/init.php';

require_guest();

$pageTitle = 'Create Account';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please try again.';
    } else {
        $fullName = clean_input($_POST['full_name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $phone = preg_replace('/\D+/', '', (string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            $errors[] = 'Full name must be between 2 and 100 characters.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (!preg_match('/^9[678]\d{8}$/', $phone)) {
            $errors[] = 'Enter a valid 10-digit Nepal mobile number.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif (
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/\d/', $password)
        ) {
            $errors[] = 'Password must contain uppercase, lowercase, and a number.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (!$errors) {
            try {
                auth_register_customer($fullName, $email, $phone, $password);
                set_flash('success', 'Account created successfully. You can now log in.');
                redirect(url('login.php'));
            } catch (InvalidArgumentException | RuntimeException $e) {
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                error_log('Registration error: ' . $e->getMessage());
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-9 col-lg-6">
            <div class="card border-0 shadow-lg">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h1 class="h3 fw-bold">Create Your Account</h1>
                        <p class="text-muted mb-0">Book your Nepal bus tickets easily.</p>
                    </div>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('register.php')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input
                                type="text"
                                class="form-control"
                                id="full_name"
                                name="full_name"
                                value="<?= e($_POST['full_name'] ?? '') ?>"
                                maxlength="100"
                                autocomplete="name"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                value="<?= e($_POST['email'] ?? '') ?>"
                                autocomplete="email"
                                required
                            >
                            <div class="form-text" id="email-status"></div>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Nepal Mobile Number</label>
                            <div class="input-group">
                                <span class="input-group-text">+977</span>
                                <input
                                    type="tel"
                                    class="form-control"
                                    id="phone"
                                    name="phone"
                                    value="<?= e($_POST['phone'] ?? '') ?>"
                                    inputmode="numeric"
                                    maxlength="10"
                                    placeholder="98XXXXXXXX"
                                    autocomplete="tel"
                                    required
                                >
                            </div>
                            <div class="form-text">Use a 10-digit number beginning with 97, 98, or 96.</div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >
                            <div class="form-text">
                                At least 8 characters with uppercase, lowercase, and a number.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input
                                type="password"
                                class="form-control"
                                id="confirm_password"
                                name="confirm_password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Create Account
                        </button>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        Already have an account?
                        <a href="<?= e(url('login.php')) ?>">Login</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const emailInput = document.getElementById('email');
    const emailStatus = document.getElementById('email-status');
    let debounceTimer;

    emailInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const email = this.value.trim();

        if (email === '') {
            emailStatus.textContent = '';
            emailStatus.className = 'form-text';
            return;
        }

        debounceTimer = setTimeout(function() {
            if (!email.includes('@')) {
                return;
            }

            const params = new URLSearchParams({ email: email });
            
            fetch('<?= url('ajax/check-email.php') ?>?' + params.toString())
                .then(response => response.json())
                .then(data => {
                    if (data.valid) {
                        emailStatus.textContent = 'Email is available';
                        emailStatus.className = 'form-text text-success';
                    } else {
                        emailStatus.textContent = data.message;
                        emailStatus.className = 'form-text text-danger';
                    }
                })
                .catch(error => {
                    console.error('Email check error:', error);
                });
        }, 500);
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
