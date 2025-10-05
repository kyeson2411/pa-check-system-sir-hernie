<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $password = sanitize($_POST['password']);
    $confirm_password = sanitize($_POST['confirm_password']);
    $role = sanitize($_POST['role']);

    $company_name = isset($_POST['company_name']) ? sanitize($_POST['company_name']) : '';
    $company_website = isset($_POST['company_website']) ? sanitize($_POST['company_website']) : '';
    $industry = isset($_POST['industry']) ? sanitize($_POST['industry']) : '';
    $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm_password) || empty($role)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif (!in_array($role, ['employer', 'applicant'])) {
        $error = 'Please select a valid role';
    } elseif ($role === 'employer' && empty($company_name)) {
        $error = 'Company name is required for employers';
    } else {
        // Check if email already exists
        $check_sql = "SELECT id FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_sql);

        if (mysqli_num_rows($check_result) > 0) {
            $error = 'Email already exists';
        } else {
            $sql = "INSERT INTO users (name, email, password, role, company_name, company_website, industry, phone) VALUES ('$name', '$email', '" . hashPassword($password) . "', '$role', " . (!empty($company_name) ? "'$company_name'" : "NULL") . ", " . (!empty($company_website) ? "'$company_website'" : "NULL") . ", " . (!empty($industry) ? "'$industry'" : "NULL") . ", " . (!empty($phone) ? "'$phone'" : "NULL") . ")";

            if (mysqli_query($conn, $sql)) {
                $success = 'Registration successful! You can now login as a ' . ($role == 'employer' ? 'employer' : 'job seeker') . '.';
            } else {
                $error = 'Error during registration: ' . mysqli_error($conn);
            }
        }
    }
}
?>

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Job Finder</title>
    <script>
        // Function to toggle employer fields visibility
        function toggleEmployerFields() {
            const employerFields = document.getElementById('employer-fields');
            const employerRadio = document.querySelector('input[name="role"][value="employer"]');

            if (employerRadio && employerRadio.checked) {
                employerFields.style.display = 'block';
                employerFields.classList.remove('hidden');
            } else {
                employerFields.style.display = 'none';
                employerFields.classList.add('hidden');
            }
        }

        // Show/hide company fields based on role selection
        document.addEventListener('DOMContentLoaded', function() {
            // Attach event listeners to role radio buttons
            const roleRadios = document.querySelectorAll('input[name="role"]');
            roleRadios.forEach(function(radio) {
                radio.addEventListener('change', toggleEmployerFields);
            });

            // Initialize the form state
            toggleEmployerFields();

            // Also check if employer is pre-selected (for page reloads)
            const employerRadio = document.querySelector('input[name="role"][value="employer"]');
            if (employerRadio && employerRadio.checked) {
                document.getElementById('employer-fields').style.display = 'block';
            }
        });
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full space-y-8 p-8">
            <div class="text-center">
                <p class="text-gray-600">Join Job Finder and start your career journey</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form class="mt-8 space-y-6" method="POST">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" id="name" name="name" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="John Doe">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">I am registering as:</label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="radio" name="role" value="applicant" checked required
                                   class="border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                            <span class="ml-2 text-sm text-gray-700">Job Seeker - I want to find and apply for jobs</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="role" value="employer" required
                                   class="border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                            <span class="ml-2 text-sm text-gray-700">Employer - I want to post jobs and hire people</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" id="email" name="email" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="john@example.com">
                </div>

                <!-- Company fields (shown only for employers) -->
                <div id="employer-fields" class="space-y-4 hidden" style="display: none;">
                    <div>
                        <label for="company_name" class="block text-sm font-medium text-gray-700">Company Name *</label>
                        <input type="text" id="company_name" name="company_name"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Your Company Name">
                    </div>

                    <div>
                        <label for="company_website" class="block text-sm font-medium text-gray-700">Company Website</label>
                        <input type="url" id="company_website" name="company_website"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="https://yourcompany.com">
                    </div>

                    <div>
                        <label for="industry" class="block text-sm font-medium text-gray-700">Industry</label>
                        <select id="industry" name="industry"
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Industry</option>
                            <option value="Technology">Technology</option>
                            <option value="Healthcare">Healthcare</option>
                            <option value="Finance">Finance</option>
                            <option value="Education">Education</option>
                            <option value="Retail">Retail</option>
                            <option value="Manufacturing">Manufacturing</option>
                            <option value="Consulting">Consulting</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                        <input type="tel" id="phone" name="phone"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="+1 (555) 123-4567">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                    <input type="password" id="password" name="password" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="Minimum 6 characters">
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="Repeat your password">
                </div>

                <div>
                    <button type="submit"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Create Account
                    </button>
                </div>
            </form>

            <div class="text-center">
                <p class="text-sm text-gray-600">
                    Already have an account?
                    <a href="login.php" class="text-blue-600 hover:text-blue-500 font-medium">Sign in</a>
                </p>
            </div>

            <div class="text-center">
                <a href="index.php" class="text-sm text-gray-600 hover:text-gray-900">
                    ← Back to homepage
                </a>
            </div>
        </div>
    </div>
</body>
</html>
