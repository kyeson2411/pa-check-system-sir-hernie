<?php
session_start();
require_once 'config.php';

// Check if user is logged in (either employer or applicant)
if (!isset($_SESSION['applicant_id']) && !isset($_SESSION['employer_id'])) {
    header('Location: login.php');
    exit();
}

// Handle different user types
if (isset($_SESSION['employer_id'])) {
    $user_id = $_SESSION['employer_id'];
    $user_name = $_SESSION['employer_name'];
    $user_role = 'employer';

    // Get employer stats - only for their own jobs and applications
    $total_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM jobs WHERE employer_id = $user_id"))['count'];
    $total_applications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.employer_id = $user_id"))['count'];
    $pending_applications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.employer_id = $user_id AND a.status = 'pending'"))['count'];

    // Get recent applications for employer - only for their jobs
    $recent_applications_sql = "SELECT a.*, j.title as job_title, j.location, j.salary, u.name as applicant_name FROM applications a JOIN jobs j ON a.job_id = j.id JOIN users u ON a.user_id = u.id WHERE j.employer_id = $user_id ORDER BY a.date_applied DESC LIMIT 3";
    $recent_applications = mysqli_query($conn, $recent_applications_sql);

} elseif (isset($_SESSION['applicant_id'])) {
    $user_id = $_SESSION['applicant_id'];
    $user_name = $_SESSION['applicant_name'];
    $user_role = 'applicant';

    $applicant_id = $_SESSION['applicant_id'];

    // Get applicant stats
    $total_applications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM applications WHERE user_id = $applicant_id"))['count'];
    $pending_applications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM applications WHERE user_id = $applicant_id AND status = 'pending'"))['count'];
    $accepted_applications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM applications WHERE user_id = $applicant_id AND status = 'accepted'"))['count'];

    // Get recent applications for applicant
    $recent_applications_sql = "SELECT a.*, j.title as job_title, j.location, j.salary FROM applications a JOIN jobs j ON a.job_id = j.id WHERE a.user_id = $applicant_id ORDER BY a.date_applied DESC LIMIT 3";
    $recent_applications = mysqli_query($conn, $recent_applications_sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Job Finder</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">
                        <?php echo $user_role == 'employer' ? 'Employer Dashboard' : 'My Dashboard'; ?>
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $user_name; ?></span>
                    <?php if ($user_role == 'employer'): ?>
                        <a href="manage_jobs.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                            Manage Jobs
                        </a>
                        <a href="applications.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                            All Applications
                        </a>
                    <?php else: ?>
                        <a href="jobs.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                            Browse Jobs
                        </a>
                        <a href="applications.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                            My Applications
                        </a>
                        <a href="profile.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                            Profile
                        </a>
                    <?php endif; ?>
                    <a href="logout.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Welcome Section -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Welcome back, <?php echo $user_name; ?>!</h2>
            <p class="text-gray-600">
                <?php echo $user_role == 'employer' ? 'Here\'s an overview of your job management system.' : 'Here\'s an overview of your job search activity.'; ?>
            </p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid md:grid-cols-3 gap-6 mb-8">
            <?php if ($user_role == 'employer'): ?>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-full">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Jobs</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $total_jobs; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-full">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Applications</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $total_applications; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-yellow-100 rounded-full">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Pending Review</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $pending_applications; ?></p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-full">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Applications</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $total_applications; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-yellow-100 rounded-full">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Pending</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $pending_applications; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-full">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Accepted</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $accepted_applications; ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="grid md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <?php if ($user_role == 'employer'): ?>
                        <a href="add_job.php" class="block w-full bg-blue-600 text-white text-center px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                            Add New Job
                        </a>
                        <a href="manage_jobs.php" class="block w-full border border-gray-300 text-gray-700 text-center px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                            Manage Jobs
                        </a>
                        <a href="applications.php" class="block w-full border border-gray-300 text-gray-700 text-center px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                            Review Applications
                        </a>
                    <?php else: ?>
                        <a href="jobs.php" class="block w-full bg-blue-600 text-white text-center px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                            Browse Jobs
                        </a>
                        <a href="applications.php" class="block w-full border border-gray-300 text-gray-700 text-center px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                            My Applications
                        </a>
                        <a href="profile.php" class="block w-full border border-gray-300 text-gray-700 text-center px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                            Update Profile
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Applications</h3>
                <div class="space-y-3">
                    <?php if (mysqli_num_rows($recent_applications) > 0): ?>
                        <?php while ($application = mysqli_fetch_assoc($recent_applications)): ?>
                            <div class="border-l-4 border-blue-500 pl-4">
                                <h4 class="font-medium text-gray-900"><?php echo $application['job_title']; ?></h4>
                                <p class="text-sm text-gray-600">
                                    <?php if ($user_role == 'employer'): ?>
                                        <?php echo $application['applicant_name']; ?> • <?php echo $application['location']; ?>
                                    <?php else: ?>
                                        <?php echo $application['location']; ?> • <?php echo $application['salary']; ?>
                                    <?php endif; ?>
                                </p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    <?php
                                    switch($application['status']) {
                                        case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                        case 'accepted': echo 'bg-green-100 text-green-800'; break;
                                        case 'rejected': echo 'bg-red-100 text-red-800'; break;
                                        case 'withdrawn': echo 'bg-orange-100 text-orange-800'; break;
                                        case 'archived': echo 'bg-gray-100 text-gray-800'; break;
                                    }
                                    ?>">
                                    <?php
                                    switch($application['status']) {
                                        case 'accepted': echo 'Accepted'; break;
                                        case 'rejected': echo 'Rejected'; break;
                                        case 'withdrawn': echo 'Withdrawn'; break;
                                        case 'archived': echo 'Archived'; break;
                                        default: echo ucfirst($application['status']);
                                    }
                                    ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500">
                            <?php if ($user_role == 'employer'): ?>
                                No applications yet. <a href="manage_jobs.php" class="text-blue-600 hover:text-blue-500">Manage jobs</a> to get started.
                            <?php else: ?>
                                No applications yet. <a href="jobs.php" class="text-blue-600 hover:text-blue-500">Browse jobs</a> to get started.
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
