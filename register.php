<?php
session_start();
$errors = $_SESSION['errors'] ?? [];
$success_message = $_SESSION['success_message'] ?? "";
unset($_SESSION['errors'], $_SESSION['success_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Red Metallic Fitness Gym - Sign Up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #000000;
            color: #ffffff;
            height: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 500px;
            width: 100%;
            padding: 30px;
            border-radius: 10px;
            background: rgba(0, 0, 0, 0.8);
            box-shadow: 0 4px 15px rgba(255, 189, 89, 0.6);
            text-align: center;
            border: 2px solid #FFBD59;
            transition: transform 0.3s ease-in-out;
        }

        .container:hover {
            transform: scale(1.02);
        }

        h2 {
            color: #FFBD59;
            font-weight: bold;
            margin-bottom: 30px;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 189, 89, 0.5);
            color: #ffffff;
            transition: all 0.3s ease-in-out;
            padding: 12px;
            font-size: 1rem;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
            border: 1px solid #FFBD59;
            box-shadow: 0 0 10px rgba(255, 189, 89, 0.5);
        }

        select.form-control {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 189, 89, 0.5);
            padding: 12px;
            font-size: 1rem;
        }

        select.form-control option {
            color: #000000;
            background-color: #ffffff;
        }

        .btn-primary {
            background: linear-gradient(135deg, #FFBD59, #996633);
            border: none;
            font-weight: bold;
            color: #000;
            padding: 12px 25px;
            font-size: 1.1rem;
            border-radius: 5px;
            transition: 0.3s ease-in-out;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #FFD480, #B38600);
            transform: scale(1.05);
            box-shadow: 0 0 10px rgba(255, 189, 89, 0.8);
        }

        .password-requirements p {
            font-size: 0.9rem;
        }

        .error {
            color: red;
        }

        .valid {
            color: green;
        }

        .error-message {
            font-size: 0.9em;
            margin-top: 5px;
            transition: all 0.3s ease;
            display: none;
        }

        .password-requirements {
            font-size: 0.9em;
            color: #6c757d;
            margin-top: 5px;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('password');
            const errorMessages = {
                length: document.getElementById('length'),
                uppercase: document.getElementById('uppercase'),
                lowercase: document.getElementById('lowercase'),
                number: document.getElementById('number'),
                special: document.getElementById('special')
            };

            function checkPassword() {
                const password = passwordInput.value;
                const checks = {
                    length: password.length >= 8,
                    uppercase: /[A-Z]/.test(password),
                    lowercase: /[a-z]/.test(password),
                    number: /\d/.test(password),
                    special: /[!@#$%^&*]/.test(password)
                };

                let allValid = true;
                for (let key in checks) {
                    if (checks[key]) {
                        errorMessages[key].textContent = '✅ ' + errorMessages[key].getAttribute('data-text');
                        errorMessages[key].style.color = 'green';
                    } else {
                        errorMessages[key].textContent = '❌ ' + errorMessages[key].getAttribute('data-text');
                        errorMessages[key].style.color = 'red';
                        allValid = false;
                    }
                }

                if (allValid && !passwordInput.matches(':focus')) {
                    for (let key in errorMessages) {
                        errorMessages[key].style.display = 'none';
                    }
                } else {
                    for (let key in errorMessages) {
                        errorMessages[key].style.display = 'block';
                    }
                }
            }

            passwordInput.addEventListener('input', checkPassword);
            passwordInput.addEventListener('focus', function () {
                for (let key in errorMessages) {
                    errorMessages[key].style.display = 'block';
                }
            });

            passwordInput.addEventListener('blur', checkPassword);
        });

        function validatePhoneNumber() {
            let phoneInput = document.getElementById("phone");
            let phoneValue = phoneInput.value.replace(/[^\d-]/g, '');

            if (phoneValue.length > 4 && phoneValue[4] !== '-') {
                phoneValue = phoneValue.slice(0, 4) + '-' + phoneValue.slice(4);
            }
            if (phoneValue.length > 8 && phoneValue[8] !== '-') {
                phoneValue = phoneValue.slice(0, 8) + '-' + phoneValue.slice(8);
            }

            if (phoneValue.length > 13) {
                phoneValue = phoneValue.slice(0, 13);
            }

            phoneInput.value = phoneValue;
        }

        function validateForm() {
            const termsCheckbox = document.getElementById('terms');
            if (!termsCheckbox.checked) {
                alert("You must agree to the Terms and Conditions to sign up.");
                return false;
            }
            return true;
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Sign Up</h2>

        <?php if (!empty($success_message)) : ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)) : ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error) : ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="process_signup.php" method="POST" onsubmit="return validateForm()">
            <div class="mb-3">
                <label class="form-label">First Name</label>
                <input type="text" class="form-control" name="firstname" value="<?= $_POST['firstname'] ?? '' ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Middle Name</label>
                <input type="text" class="form-control" name="middlename" value="<?= $_POST['middlename'] ?? '' ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control" name="lastname" value="<?= $_POST['lastname'] ?? '' ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Sex</label>
                <select name="sex" id="sex" class="form-control">
                    <option value="">Please Select</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Membership Type</label>
                <select name="membership_type" id="membership_type" class="form-control">
                    <option value="">Please Select</option>
                    <option value="Student">Student</option>
                    <option value="Regular">Regular</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Gmail Address</label>
                <input type="email" class="form-control" name="email" value="<?= $_POST['email'] ?? '' ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="tel" class="form-control" name="phone" id="phone" value="<?= $_POST['phone'] ?? '' ?>" placeholder="0912-345-6789" pattern="\d{4}-\d{3}-\d{4}" required oninput="validatePhoneNumber()">
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" id="password" required>
                <div class="error-message" id="length" data-text="At least 8 characters">❌ At least 8 characters</div>
                <div class="error-message" id="uppercase" data-text="At least 1 uppercase letter">❌ Should include at least 1 uppercase letter</div>
                <div class="error-message" id="lowercase" data-text="At least 1 lowercase letter">❌ Should include at least 1 lowercase letter</div>
                <div class="error-message" id="number" data-text="At least 1 number">❌ Should include at least 1 number</div>
                <div class="error-message" id="special" data-text="At least 1 special character (!@#$%^&*)">❌ Should include at least 1 special character (!@#$%^&*)</div>
            </div>

            <div class="mb-3">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms">
                    I agree to the
                    <a href="terms_conditions.php" target="_blank">Terms and Conditions</a>.
                </label>
            </div>

            <button type="submit" class="btn btn-primary">Sign Up</button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.min.js"></script>
</body>
</html>
