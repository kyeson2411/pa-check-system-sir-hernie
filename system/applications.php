<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['employer_id']) && !isset($_SESSION['applicant_id'])) {
    header('Location: login.php');
    exit();
}

// Handle view type (current vs history)
$view_type = isset($_GET['view']) ? sanitize($_GET['view']) : 'current';

// Handle filtering
$experience_filter = isset($_GET['experience_level']) ? sanitize($_GET['experience_level']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$job_filter = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;

// Handle application withdrawal (only for applicants)
if (isset($_POST['withdraw_application']) && isset($_SESSION['applicant_id'])) {
    $application_id = (int)$_POST['application_id'];

    // Verify the application belongs to this applicant
    $check_sql = "SELECT id FROM applications WHERE id = $application_id AND user_id = " . $_SESSION['applicant_id'];
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) > 0) {
        $update_sql = "UPDATE applications SET status = 'withdrawn' WHERE id = $application_id";
        mysqli_query($conn, $update_sql);
    }

    // Redirect to refresh the page
    header('Location: applications.php');
    exit();
}

// Handle status update (only for employers)
if (isset($_POST['update_status']) && isset($_SESSION['employer_id'])) {
    $application_id = (int)$_POST['application_id'];
    $status = sanitize($_POST['status']);

    // Get the application details first
    $app_sql = "SELECT user_id, job_id FROM applications WHERE id = $application_id";
    $app_result = mysqli_query($conn, $app_sql);
    $application = mysqli_fetch_assoc($app_result);

    if ($application && $status === 'accepted') {
        $user_id = $application['user_id'];

        // Auto-cancel all other pending applications from this user
        $cancel_sql = "UPDATE applications SET status = 'withdrawn' WHERE user_id = $user_id AND status = 'pending' AND id != $application_id";
        mysqli_query($conn, $cancel_sql);
    }

    $sql = "UPDATE applications SET status = '$status' WHERE id = $application_id";
    mysqli_query($conn, $sql);

    // Redirect to refresh the page and show updated status with current filters
    $redirect_url = 'applications.php';
    if ($view_type !== 'current') {
        $redirect_url .= '?view=' . $view_type;
    }
    if (!empty($experience_filter)) {
        $redirect_url .= (strpos($redirect_url, '?') === false ? '?' : '&') . 'experience_level=' . urlencode($experience_filter);
    }
    if (!empty($status_filter)) {
        $redirect_url .= (strpos($redirect_url, '?') === false ? '?' : '&') . 'status=' . urlencode($status_filter);
    }
    if ($job_filter > 0) {
        $redirect_url .= (strpos($redirect_url, '?') === false ? '?' : '&') . 'job_id=' . $job_filter;
    }

    header('Location: ' . $redirect_url);
    exit();
}

// Determine user role and get user info
if (isset($_SESSION['employer_id'])) {
    $user_role = 'employer';
    $user_id = $_SESSION['employer_id'];
    $user_name = $_SESSION['employer_name'];
} elseif (isset($_SESSION['applicant_id'])) {
    $user_role = 'applicant';
    $user_id = $_SESSION['applicant_id'];
    $user_name = $_SESSION['applicant_name'];
}

// Build query for applications with filters
$where_conditions = array();

// For employers: show only applications for their jobs, for applicants: show only their own (excluding archived by default)
if ($user_role === 'employer') {
    $where_conditions[] = "j.employer_id = $user_id"; // Only show applications for jobs posted by this employer
} elseif ($user_role === 'applicant') {
    // For applicants, exclude archived by default unless specifically requested
    if (empty($status_filter) || $status_filter !== 'archived') {
        $where_conditions[] = "a.user_id = $user_id AND (a.status != 'archived' OR a.status IS NULL)";
    } else {
        $where_conditions[] = "a.user_id = $user_id"; // Show all including archived when filtered
    }
}

if (!empty($experience_filter)) {
    $where_conditions[] = "a.selected_experience_level = '$experience_filter'";
}

if (!empty($status_filter)) {
    $where_conditions[] = "a.status = '$status_filter'";
} elseif ($user_role === 'employer') {
    // For employers, set default view based on tab
    if ($view_type === 'current') {
        $where_conditions[] = "a.status = 'pending'";
    } elseif ($view_type === 'history') {
        $where_conditions[] = "a.status IN ('accepted', 'rejected', 'withdrawn')";
    }
}
// For applicants, don't add default status filter - they see all their applications

$where_clause = implode(' AND ', $where_conditions);

// Build query based on user role
if ($user_role === 'employer') {
    $sql = "SELECT a.*, j.title as job_title, j.location, u.name as applicant_name, u.email as applicant_email
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            JOIN users u ON a.user_id = u.id
            WHERE $where_clause
            ORDER BY a.date_applied DESC";
} elseif ($user_role === 'applicant') {
    $sql = "SELECT a.*, j.title as job_title, j.location, j.salary
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            WHERE $where_clause
            ORDER BY a.date_applied DESC";
}

$applications = mysqli_query($conn, $sql);

// Get filter options based on user role
if ($user_role === 'employer') {
    // Get all jobs for filter dropdown (context-aware) - only show employer's own jobs
    $jobs_where = " WHERE j.employer_id = $user_id";
    if ($view_type === 'current') {
        $jobs_where .= " AND id IN (SELECT DISTINCT job_id FROM applications WHERE status = 'pending')";
    } elseif ($view_type === 'history') {
        $jobs_where .= " AND id IN (SELECT DISTINCT job_id FROM applications WHERE status IN ('accepted', 'rejected', 'withdrawn'))";
    }
    $jobs_sql = "SELECT id, title FROM jobs j$jobs_where ORDER BY title";
    $jobs_result = mysqli_query($conn, $jobs_sql);

    // Get unique experience levels for filter (context-aware) - only from employer's job applications
    $exp_where = " JOIN jobs j ON a.job_id = j.id WHERE j.employer_id = $user_id";
    if ($view_type === 'current') {
        $exp_where .= " AND a.status = 'pending'";
    } elseif ($view_type === 'history') {
        $exp_where .= " AND a.status IN ('accepted', 'rejected', 'withdrawn')";
    }
    $experience_levels_sql = "SELECT DISTINCT a.selected_experience_level FROM applications a$exp_where AND a.selected_experience_level IS NOT NULL AND a.selected_experience_level != '' ORDER BY a.selected_experience_level";
    $experience_levels_result = mysqli_query($conn, $experience_levels_sql);
} elseif ($user_role === 'applicant') {
    // For applicants, get jobs they've applied to (including archived if filtered)
    $jobs_base_sql = "SELECT DISTINCT j.id, j.title FROM jobs j JOIN applications a ON j.id = a.job_id WHERE a.user_id = $user_id";
    if (!empty($status_filter) && $status_filter === 'archived') {
        $jobs_base_sql .= " AND a.status = 'archived'";
    } elseif (empty($status_filter)) {
        $jobs_base_sql .= " AND (a.status != 'archived' OR a.status IS NULL)";
    } else {
        $jobs_base_sql .= " AND a.status = '$status_filter'";
    }
    $jobs_sql = $jobs_base_sql . " ORDER BY j.title";
    $jobs_result = mysqli_query($conn, $jobs_sql);

    // Get experience levels from applicant's applications (including archived if filtered)
    $exp_base_sql = "SELECT DISTINCT a.selected_experience_level FROM applications a WHERE a.user_id = $user_id AND a.selected_experience_level IS NOT NULL AND a.selected_experience_level != ''";
    if (!empty($status_filter) && $status_filter === 'archived') {
        $exp_base_sql .= " AND a.status = 'archived'";
    } elseif (empty($status_filter)) {
        $exp_base_sql .= " AND (a.status != 'archived' OR a.status IS NULL)";
    } else {
        $exp_base_sql .= " AND a.status = '$status_filter'";
    }
    $experience_levels_sql = $exp_base_sql . " ORDER BY a.selected_experience_level";
    $experience_levels_result = mysqli_query($conn, $experience_levels_sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $user_role === 'employer' ? ucfirst($view_type) : 'My'; ?> Applications - <?php echo $user_role === 'employer' ? 'Employer' : 'Job Seeker'; ?> Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">
                        <?php echo $user_role === 'employer' ? 'Manage Applications' : 'My Applications'; ?>
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $user_name; ?></span>
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-900">← Dashboard</a>
                    <a href="logout.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- View Tabs (only for employers) -->
        <?php if ($user_role === 'employer'): ?>
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex">
                    <a href="?view=current<?php echo !empty($experience_filter) ? '&experience_level=' . urlencode($experience_filter) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $job_filter > 0 ? '&job_id=' . $job_filter : ''; ?>"
                       class="py-4 px-6 text-sm font-medium <?php echo $view_type === 'current' ? 'border-b-2 border-blue-500 text-blue-600' : 'text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> border-transparent">
                        Current Applications
                    </a>
                    <a href="?view=history<?php echo !empty($experience_filter) ? '&experience_level=' . urlencode($experience_filter) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $job_filter > 0 ? '&job_id=' . $job_filter : ''; ?>"
                       class="py-4 px-6 text-sm font-medium <?php echo $view_type === 'history' ? 'border-b-2 border-blue-500 text-blue-600' : 'text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> border-transparent">
                        Application History
                    </a>
                </nav>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filters Section -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Filter Applications</h3>
            <form method="GET" class="grid md:grid-cols-4 gap-4">
                <input type="hidden" name="view" value="<?php echo $view_type; ?>">
                <div>
                    <label for="experience_level" class="block text-sm font-medium text-gray-700 mb-2">Experience Level</label>
                    <select id="experience_level" name="experience_level" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Experience Levels</option>
                        <?php while ($exp_level = mysqli_fetch_assoc($experience_levels_result)): ?>
                            <option value="<?php echo $exp_level['selected_experience_level']; ?>"
                                    <?php echo $experience_filter == $exp_level['selected_experience_level'] ? 'selected' : ''; ?>>
                                <?php echo $exp_level['selected_experience_level']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select id="status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Statuses</option>
                        <?php if ($user_role === 'employer'): ?>
                            <?php if ($view_type === 'current'): ?>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <?php else: ?>
                                <option value="accepted" <?php echo $status_filter == 'accepted' ? 'selected' : ''; ?>>Accept</option>
                                <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Reject</option>
                                <option value="withdrawn" <?php echo $status_filter == 'withdrawn' ? 'selected' : ''; ?>>Withdrawn</option>
                            <?php endif; ?>
                        <?php else: ?>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="accepted" <?php echo $status_filter == 'accepted' ? 'selected' : ''; ?>>Accept</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Reject</option>
                            <option value="withdrawn" <?php echo $status_filter == 'withdrawn' ? 'selected' : ''; ?>>Withdrawn</option>
                            <option value="archived" <?php echo $status_filter == 'archived' ? 'selected' : ''; ?>>Archived</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div>
                    <label for="job_id" class="block text-sm font-medium text-gray-700 mb-2">Job</label>
                    <select id="job_id" name="job_id" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Jobs</option>
                        <?php while ($job = mysqli_fetch_assoc($jobs_result)): ?>
                            <option value="<?php echo $job['id']; ?>"
                                    <?php echo $job_filter == $job['id'] ? 'selected' : ''; ?>>
                                <?php echo $job['title']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="flex items-end space-x-2">
                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                        Filter
                    </button>
                    <a href="applications.php<?php echo $user_role === 'employer' ? '?view=' . $view_type : ''; ?>" class="w-full bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 transition-colors text-center">
                        Clear
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow">
            <?php if (mysqli_num_rows($applications) > 0): ?>
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">
                        <?php echo $view_type === 'current' ? 'Current Applications' : 'Application History'; ?>
                        <?php if (!empty($experience_filter) || !empty($status_filter) || $job_filter > 0): ?>
                            <span class="text-sm font-normal text-gray-500">(Filtered)</span>
                        <?php endif; ?>
                    </h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <?php if ($user_role === 'employer'): ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant</th>
                                <?php endif; ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Experience Level</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Experience & Qualifications</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied Date</th>
                                <?php if ($user_role === 'employer' && $view_type === 'history'): ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <?php endif; ?>
                                <?php if ($user_role === 'employer' && $view_type === 'current'): ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                <?php endif; ?>
                                <?php if ($user_role === 'applicant'): ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($application = mysqli_fetch_assoc($applications)): ?>
                                <tr>
                                    <?php if ($user_role === 'employer'): ?>
                                    <td class="px-6 py-4">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo $application['applicant_name']; ?></div>
                                            <div class="text-sm text-gray-500"><?php echo $application['applicant_email']; ?></div>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                    <td class="px-6 py-4">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo $application['job_title']; ?></div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo $application['location']; ?>
                                                <?php if ($user_role === 'applicant' && isset($application['salary'])): ?>
                                                    • <?php echo $application['salary']; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                            <?php echo !empty($application['selected_experience_level']) ? $application['selected_experience_level'] : 'Not specified'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="max-w-xs">
                                            <div class="text-sm text-gray-900 line-clamp-3 <?php if (strlen($application['experience_qualification']) > 100): ?>cursor-pointer hover:bg-gray-50<?php endif; ?>"
                                                 <?php if (strlen($application['experience_qualification']) > 100): ?>
                                                 onclick="showExperience('<?php echo htmlspecialchars(addslashes($application['experience_qualification'])); ?>')"
                                                 title="Click to view full experience & qualifications"
                                                 <?php endif; ?>>
                                                <?php echo htmlspecialchars(substr($application['experience_qualification'], 0, 100)); ?>
                                                <?php if (strlen($application['experience_qualification']) > 100): ?>
                                                    <span class="text-blue-600 hover:text-blue-800">... (click to expand)</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M d, Y', strtotime($application['date_applied'])); ?>
                                    </td>
                                    <?php if ($user_role === 'employer' && $view_type === 'history'): ?>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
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
                                    </td>
                                    <?php endif; ?>
                                    <?php if ($user_role === 'employer' && $view_type === 'current'): ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="application_id" value="<?php echo $application['id']; ?>">
                                                <select name="status" onchange="this.form.submit()"
                                                        class="text-sm border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                                    <option value="pending" <?php echo $application['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="accepted" <?php echo $application['status'] == 'accepted' ? 'selected' : ''; ?>>Accept</option>
                                                    <option value="rejected" <?php echo $application['status'] == 'rejected' ? 'selected' : ''; ?>>Reject</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                    <?php if ($user_role === 'applicant'): ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <?php if ($application['status'] === 'pending'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="application_id" value="<?php echo $application['id']; ?>">
                                                <button type="submit" name="withdraw_application" value="1"
                                                        onclick="return confirm('Are you sure you want to withdraw this application?')"
                                                        class="text-orange-600 hover:text-orange-900 text-sm font-medium">
                                                    Withdraw Application
                                                </button>
                                            </form>
                                            <?php else: ?>
                                            <span class="text-gray-500 text-sm">Application <?php echo ucfirst($application['status']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="px-6 py-8 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">
                        <?php echo $user_role === 'employer'
                            ? ($view_type === 'current' ? 'No pending applications' : 'No application history')
                            : 'No applications yet'; ?>
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        <?php if ($user_role === 'employer'): ?>
                            <?php echo $view_type === 'current'
                                ? 'Applications will appear here once users start applying for jobs.'
                                : 'Accepted, rejected, and withdrawn applications will appear here once you process applications.'; ?>
                        <?php else: ?>
                            <?php if (empty($status_filter)): ?>
                                You haven't applied for any jobs yet. <a href="jobs.php" class="text-blue-600 hover:text-blue-500">Browse jobs</a> to get started.
                            <?php else: ?>
                                No applications match your current filters. Try adjusting your search criteria.
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Experience Modal -->
    <div id="experienceModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Experience & Qualifications</h3>
                    <button id="closeModal" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div id="modalContent" class="mt-2 text-sm text-gray-700 max-h-96 overflow-y-auto">
                    <!-- Content will be inserted here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function showExperience(experienceText) {
            document.getElementById('modalContent').innerHTML = '<p>' + experienceText.replace(/\n/g, '<br>') + '</p>';
            document.getElementById('experienceModal').classList.remove('hidden');
        }

        document.getElementById('closeModal').addEventListener('click', function() {
            document.getElementById('experienceModal').classList.add('hidden');
        });

        // Close modal when clicking outside
        document.getElementById('experienceModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
