<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// CORRECTED PATHS
require_once __DIR__ . '/../../src/php/utils/session.php';
require_once __DIR__ . '/../../config/db.php';

checkSession('student');

$pageTitle = 'Student Dashboard';
$name = htmlspecialchars($_SESSION['user']['name']);
$userId = $_SESSION['user']['id'];

// --- REVISED QUERY TO FETCH FULL CLASS NAME ---
$fullClassName = 'Not Assigned';
try {
    $sql = "
        SELECT 
            CONCAT(c.name, ' - ', deg.abbreviation) AS full_class_name
        FROM students s
        JOIN classes c ON s.class_id = c.id
        JOIN degrees deg ON c.degree_id = deg.id  -- <<< FIX: Join degrees from classes
        WHERE s.user_id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $fullClassName = $stmt->fetchColumn() ?: 'Not Assigned';
} catch (PDOException $e) {
    // For a production environment, you would log this error.
    // error_log("Error fetching student class name: " . $e->getMessage());
}

// Check for redirect message from leave submission
$message = $_GET['message'] ?? '';
$status = $_GET['status'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <script src="../js/tailwindcss.js"></script>
    <style>
        @keyframes slide-in { 
            from { transform: translateX(100%); opacity: 0 } 
            to { transform: translateX(0); opacity: 1 } 
        }
        .animate-slide-in { 
            animation: slide-in 0.3s ease forwards; 
        }
    </style>
</head>
<body class="bg-gray-100">

<?php require_once __DIR__ . '/../../src/php/utils/header.php'; // Include the navigation bar ?>

<main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
    <div class="space-y-8">
        
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h1 class="text-3xl font-bold text-gray-800">Student Dashboard</h1>
            <p class="mt-2 text-lg text-gray-600">Welcome, <?php echo $name; ?>. Class: <span class="font-semibold"><?php echo htmlspecialchars($fullClassName); ?></span></p>
        </div>

        <div class="bg-white p-6 sm:p-8 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Apply for Leave</h2>
            
            <?php if (!empty($message)): ?>
                <div class="p-4 mb-4 rounded-md <?php echo $status === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form action="../../src/php/student/submit-leave.php" method="POST" class="space-y-4 max-w-lg">
                <div class="flex items-center space-x-4">
                    <label class="inline-flex items-center"><input type="radio" name="leave_type" value="single" class="form-radio text-indigo-600" checked><span class="ml-2">Single Day</span></label>
                    <label class="inline-flex items-center"><input type="radio" name="leave_type" value="multi" class="form-radio text-indigo-600"><span class="ml-2">Multi-Day</span></label>
                </div>
                <div>
                    <label for="from_date" class="block text-sm font-medium text-gray-700">From Date</label>
                    <input type="date" id="from_date" name="from_date" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div id="toDateField" class="hidden">
                    <label for="to_date" class="block text-sm font-medium text-gray-700">To Date</label>
                    <input type="date" id="to_date" name="to_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700">Reason</label>
                    <textarea id="reason" name="reason" rows="3" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>
                <button type="submit" class="w-full px-4 py-2 text-white bg-indigo-600 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">Submit Leave Request</button>
            </form>
        </div>

        <div class="bg-white p-6 sm:p-8 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">My Leave History</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">From</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">To</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reason</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Comments</th>
                        </tr>
                    </thead>
                    <tbody id="leaveRequestsTable" class="bg-white divide-y divide-gray-200">
                        </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
    // Helper function to format dates
    function formatDate(dateString) {
        if (!dateString || dateString === '0000-00-00') return 'N/A';
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return new Date(dateString + 'T00:00:00').toLocaleDateString('en-IN', options);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const leaveRequestsTable = document.getElementById('leaveRequestsTable');
        const toDateField = document.getElementById('toDateField');
        const toDateInput = document.getElementById('to_date');
        
        document.querySelectorAll('input[name="leave_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                toDateField.classList.toggle('hidden', this.value === 'single');
                if (this.value === 'multi') {
                    toDateInput.setAttribute('required', 'required');
                } else {
                    toDateInput.removeAttribute('required');
                }
            });
        });

        // SECURE VERSION for student/dashboard.php

        const fetchLeaveRequests = async () => {
            const leaveRequestsTable = document.getElementById('leaveRequestsTable');
            try {
                const response = await fetch('../../src/php/student/submit-leave.php?action=list');
                const requests = await response.json();
                
                // 1. Clear the table body safely
                leaveRequestsTable.innerHTML = '';

                if (requests && requests.length > 0) {
                    // 2. Loop and create rows securely
                    requests.forEach(req => {
                        const tr = document.createElement('tr');

                        // --- From Date Cell (Safe) ---
                        const tdFrom = document.createElement('td');
                        tdFrom.className = 'px-6 py-4 whitespace-nowrap text-sm text-gray-900';
                        tdFrom.textContent = formatDate(req.from_date);
                        tr.appendChild(tdFrom);

                        // --- To Date Cell (Safe) ---
                        const tdTo = document.createElement('td');
                        tdTo.className = 'px-6 py-4 whitespace-nowrap text-sm text-gray-900';
                        tdTo.textContent = formatDate(req.to_date);
                        tr.appendChild(tdTo);

                        // --- Reason Cell (SECURED) ---
                        const tdReason = document.createElement('td');
                        tdReason.className = 'px-6 py-4 text-sm text-gray-500';
                        tdReason.textContent = req.reason; // Use .textContent
                        tr.appendChild(tdReason);

                        // --- Status Cell (Safe) ---
                        const tdStatus = document.createElement('td');
                        tdStatus.className = 'px-6 py-4 whitespace-nowrap';
                        const statusSpan = document.createElement('span');
                        statusSpan.className = `px-2 inline-flex text-xs leading-5 font-semibold rounded-full capitalize
                            ${req.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : ''}
                            ${req.status === 'approved' ? 'bg-green-100 text-green-800' : ''}
                            ${req.status === 'rejected' ? 'bg-red-100 text-red-800' : ''}`;
                        statusSpan.textContent = req.status; // Use .textContent
                        tdStatus.appendChild(statusSpan);
                        tr.appendChild(tdStatus);

                        // --- Comments Cell (SECURED) ---
                        const tdComment = document.createElement('td');
                        tdComment.className = 'px-6 py-4 text-sm text-gray-500';
                        tdComment.textContent = req.review_comment || 'N/A'; // Use .textContent
                        tr.appendChild(tdComment);
                        
                        // 3. Append the secure row
                        leaveRequestsTable.appendChild(tr);
                    });

                } else {
                    leaveRequestsTable.innerHTML = `<tr><td colspan="5" class="px-6 py-4 text-center text-gray-500">No leave requests found.</td></tr>`;
                }
            } catch(e) {
                leaveRequestsTable.innerHTML = `<tr><td colspan="5" class="px-6 py-4 text-center text-red-500">Error loading requests. Please try again later.</td></tr>`;
            }
        };
        
        fetchLeaveRequests();
    });
</script>

</body>
</html>