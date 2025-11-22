<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/../../src/php/utils/session.php';
require_once __DIR__ . '/../../config/db.php';

checkSession('teacher');

$pageTitle = 'Teacher Dashboard';
$userId = $_SESSION['user']['id'];

// --- REVISED QUERY TO FETCH FULL CLASS NAME ---
$isClassTeacher = false;
$fullClassName = '';
try {
    $sql = "
        SELECT 
            CONCAT(
                SUBSTRING_INDEX(c.name, ' - ', 1),  -- '1st Year'
                ' - ',
                deg.abbreviation,                   -- 'BCA'
                ' - ',
                SUBSTRING_INDEX(c.name, ' - ', -1)  -- 'A'
            ) AS full_class_name
        FROM classes c
        JOIN degrees deg ON c.degree_id = deg.id
        WHERE c.teacher_id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    
    if ($classData = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $isClassTeacher = true;
        $fullClassName = htmlspecialchars($classData['full_class_name']);
    }
} catch (PDOException $e) {
    // For production, you would log this error.
    // error_log("Error fetching teacher's class name: " . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <script src="../js/tailwindcss.js"></script>
    <style>
        /* Animation for the pop-up notifications */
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
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b">
            <h1 class="text-3xl font-bold text-gray-800">Teacher Dashboard</h1>
            <?php if ($isClassTeacher): ?>
                <p class="mt-2 text-lg text-gray-600">You are the class teacher for: <span class="font-bold text-indigo-600"><?php echo $fullClassName; ?></span></p>
            <?php else: ?>
                <p class="mt-2 text-lg text-gray-600">You are not currently assigned as a class teacher.</p>
            <?php endif; ?>
        </div>

        <div class="px-6 border-b border-gray-200">
            <nav class="-mb-px flex space-x-6" id="tab-nav">
                <?php if ($isClassTeacher): ?>
                    <button data-target="pending-section" class="tab-btn whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm border-indigo-500 text-indigo-600">Pending Requests</button>
                    <button data-target="history-section" class="tab-btn whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">Leave History</button>
                <?php endif; ?>
                <button data-target="absent-section" class="tab-btn whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm <?php echo !$isClassTeacher ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">Today's Absences</button>
            </nav>
        </div>

        <div class="p-6">
            <?php if ($isClassTeacher): ?>
            <div id="pending-section" class="tab-content space-y-4">
                <div id="pendingRequestsList"></div>
            </div>
            <div id="history-section" class="tab-content space-y-4 hidden">
                <div id="historyList"></div>
            </div>
            <?php endif; ?>
            <div id="absent-section" class="tab-content <?php echo $isClassTeacher ? 'hidden' : ''; ?>">
                <div class="md:flex justify-between items-center mb-4 space-y-2 md:space-y-0">
                    <h3 class="text-xl font-semibold text-gray-700">Students on Approved Leave Today</h3>
                    <div class="flex space-x-4">
                        <select id="filterDegree" class="p-2 border rounded-md shadow-sm"></select>
                        <select id="filterClass" class="p-2 border rounded-md shadow-sm"></select>
                    </div>
                </div>
                <div id="absentList" class="overflow-x-auto"></div>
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
    
    // Helper function for notifications
    function showToast(message, type = 'success') {
        let toastContainer = document.getElementById('toastContainer');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'toastContainer';
            toastContainer.className = 'fixed top-20 right-5 space-y-2 z-50';
            document.body.appendChild(toastContainer);
        }

        const toast = document.createElement('div');
        toast.className = `px-4 py-2 rounded shadow-lg text-white ${type === 'success' ? 'bg-green-500' : 'bg-red-500'} animate-slide-in`;
        toast.textContent = message;
        toastContainer.appendChild(toast);
        setTimeout(() => {
            toast.style.transition = 'opacity 0.5s ease';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const tabs = document.querySelectorAll('.tab-btn');
        const contents = document.querySelectorAll('.tab-content');
        const isClassTeacher = <?php echo $isClassTeacher ? 'true' : 'false'; ?>;

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(item => {
                    item.classList.remove('border-indigo-500', 'text-indigo-600');
                    item.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
                });
                tab.classList.add('border-indigo-500', 'text-indigo-600');
                tab.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');

                contents.forEach(content => content.classList.add('hidden'));
                document.getElementById(tab.dataset.target).classList.remove('hidden');
            });
        });

        // SECURE VERSION for teacher/dashboard.php

        const renderPendingRequests = (requests) => {
            const list = document.getElementById('pendingRequestsList');
            if (!list) return;

            // 1. Clear the list safely
            list.innerHTML = ''; 

            if (!requests || requests.length === 0) {
                list.innerHTML = '<p class="text-gray-500">No pending leave requests.</p>';
                return;
            }

            // 2. Loop through each request
            requests.forEach(req => {
                // --- Create Elements ---
                const card = document.createElement('div');
                card.className = 'border p-4 rounded-lg shadow-sm bg-gray-50';

                const nameP = document.createElement('p');
                nameP.className = 'font-bold text-lg text-gray-800';
                
                // --- SECURELY SET TEXT ---
                nameP.textContent = req.student_name; // Use .textContent

                const periodP = document.createElement('p');
                periodP.className = 'text-sm text-gray-600';
                // This is safe because it's your own HTML, not user data
                periodP.innerHTML = `<strong>Period:</strong> ${formatDate(req.from_date)} to ${formatDate(req.to_date)}`;

                const reasonP = document.createElement('p');
                reasonP.className = 'mt-2';
                reasonP.innerHTML = '<strong>Reason: </strong>'; // Safe part
                
                // --- SECURELY APPEND USER TEXT ---
                // This treats req.reason as plain text, not HTML
                reasonP.appendChild(document.createTextNode(req.reason || 'N/A'));

                const textarea = document.createElement('textarea');
                textarea.className = 'w-full p-2 border rounded mt-2 text-sm';
                textarea.placeholder = 'Add a comment (optional)';
                textarea.dataset.requestId = req.id;

                const actionsDiv = document.createElement('div');
                actionsDiv.className = 'flex space-x-2 mt-2';

                const approveBtn = document.createElement('button');
                approveBtn.className = 'bg-green-500 text-white px-3 py-1 text-sm rounded approve-btn';
                approveBtn.dataset.id = req.id;
                approveBtn.textContent = 'Approve'; // Use .textContent

                const rejectBtn = document.createElement('button');
                rejectBtn.className = 'bg-red-500 text-white px-3 py-1 text-sm rounded reject-btn';
                rejectBtn.dataset.id = req.id;
                rejectBtn.textContent = 'Reject'; // Use .textContent

                // --- Build the Card ---
                actionsDiv.appendChild(approveBtn);
                actionsDiv.appendChild(rejectBtn);

                card.appendChild(nameP);
                card.appendChild(periodP);
                card.appendChild(reasonP);
                card.appendChild(textarea);
                card.appendChild(actionsDiv);

                // 3. Append the final secure card to the list
                list.appendChild(card);
            });
        };

        // --- SECURE RENDER LEAVE HISTORY ---
        const renderLeaveHistory = (requests) => {
            const list = document.getElementById('historyList');
            if (!list) return;
            
            list.innerHTML = ''; // Clear list

            if (!requests || requests.length === 0) {
                list.innerHTML = '<p class="text-gray-500">No leave history available.</p>';
                return;
            }

            requests.forEach(req => {
                const card = document.createElement('div');
                card.className = 'border p-4 rounded-lg shadow-sm';

                const headerDiv = document.createElement('div');
                headerDiv.className = 'flex justify-between items-center';

                const nameP = document.createElement('p');
                nameP.className = 'font-bold text-lg text-gray-800';
                nameP.textContent = req.student_name; // SECURE
                headerDiv.appendChild(nameP);

                const statusSpan = document.createElement('span');
                statusSpan.className = `px-2 inline-flex text-xs leading-5 font-semibold rounded-full capitalize ${req.status === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
                statusSpan.textContent = req.status; // SECURE
                headerDiv.appendChild(statusSpan);
                
                card.appendChild(headerDiv);

                const periodP = document.createElement('p');
                periodP.className = 'text-sm text-gray-600';
                periodP.innerHTML = `<strong>Period:</strong> ${formatDate(req.from_date)} to ${formatDate(req.to_date)}`; // Safe
                card.appendChild(periodP);

                const reasonP = document.createElement('p');
                reasonP.className = 'mt-2 text-sm';
                reasonP.innerHTML = '<strong>Reason: </strong>'; // Safe
                reasonP.appendChild(document.createTextNode(req.reason || 'N/A')); // SECURE
                card.appendChild(reasonP);

                const commentP = document.createElement('p');
                commentP.className = 'mt-1 text-sm';
                commentP.innerHTML = '<strong>Comment: </strong>'; // Safe
                commentP.appendChild(document.createTextNode(req.review_comment || 'N/A')); // SECURE
                card.appendChild(commentP);
                
                list.appendChild(card);
            });
        };
        
        // In public/teacher/dashboard.php <script>

        // --- SECURE RENDER ABSENT STUDENTS ---
        const renderAbsentStudents = (requests) => {
            const list = document.getElementById('absentList');
            if (!list) return;

            list.innerHTML = ''; // Clear list

            if (!requests || requests.length === 0) {
                list.innerHTML = '<p class="text-gray-500">No students are on approved leave today.</p>';
                return;
            }

            // Create table structure
            const table = document.createElement('table');
            table.className = 'min-w-full table-auto border border-gray-200';
            
            const thead = document.createElement('thead');
            thead.className = 'bg-gray-50';
            thead.innerHTML = `<tr>
                <th class="px-4 py-2 border-b text-left text-sm font-medium text-gray-600">Student</th>
                <th class="px-4 py-2 border-b text-left text-sm font-medium text-gray-600">Class</th>
            </tr>`;
            
            const tbody = document.createElement('tbody');
            tbody.className = 'bg-white';

            // Loop and create rows securely
            requests.forEach(req => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-gray-50';

                const tdStudent = document.createElement('td');
                tdStudent.className = 'px-4 py-2 border-b text-sm';
                tdStudent.textContent = req.student_name; // SECURE
                tr.appendChild(tdStudent);

                const tdClass = document.createElement('td');
                tdClass.className = 'px-4 py-2 border-b text-sm';
                tdClass.textContent = req.class_name || 'N/A'; // SECURE
                tr.appendChild(tdClass);
                
                tbody.appendChild(tr);
            });

            table.appendChild(thead);
            table.appendChild(tbody);
            list.appendChild(table);
        };

        const fetchRequests = async (status, classId = null, degreeId = null) => {
            let url = `../../src/php/teacher/requests.php?action=${status}`;
            if (classId) url += `&class_id=${classId}`;
            if (degreeId) url += `&degree_id=${degreeId}`; // <-- This is the change
            
            try {
                const response = await fetch(url);
                const data = await response.json();
                if (data.success) {
                    if (status === 'pending') renderPendingRequests(data.requests);
                    else if (status === 'history') renderLeaveHistory(data.requests);
                    else if (status === 'absent') renderAbsentStudents(data.requests);
                }
            } catch(e) { console.error('Fetch failed:', e); }
        };

        const populateDropdown = (selectElement, data, defaultText, nameField = 'name') => {
            selectElement.innerHTML = `<option value="">${defaultText}</option>`;
            data.forEach(item => {
                const option = new Option(item[nameField], item.id);
                selectElement.appendChild(option);
});
        };
        
        const fetchFilterData = async () => {
            try {
                const classRes = await fetch('../../src/php/teacher/requests.php?action=listClasses');
                const classes = await classRes.json();
                if (classes.success) {
                    populateDropdown(document.getElementById('filterClass'), classes.data, 'All Classes', 'full_name');
                }

                // --- THIS IS THE CHANGE ---
                const degreeRes = await fetch('../../src/php/teacher/requests.php?action=listDegrees');
                const degrees = await degreeRes.json();
                if (degrees.success) {
                    // Populate the new 'filterDegree' dropdown
                    populateDropdown(document.getElementById('filterDegree'), degrees.data, 'All Degrees');
                }
                // --- END OF CHANGE ---
            } catch(e) {
                console.error('Failed to fetch filter data:', e);
            }
        };

        const handleFilterChange = () => {
            fetchRequests(
                'absent', 
                document.getElementById('filterClass').value, 
                document.getElementById('filterDegree').value // <-- CHANGED
            );
        };
        document.getElementById('filterClass').addEventListener('change', handleFilterChange);
        document.getElementById('filterDegree').addEventListener('change', handleFilterChange); // <-- CHANGED

        const pendingList = document.getElementById('pendingRequestsList');
        if(pendingList) {
            pendingList.addEventListener('click', async (e) => {
                const target = e.target;
                if (target.classList.contains('approve-btn') || target.classList.contains('reject-btn')) {
                    target.disabled = true; // Prevent double clicks
                    const requestId = target.dataset.id;
                    const action = target.classList.contains('approve-btn') ? 'approve' : 'reject';
                    const comment = document.querySelector(`textarea[data-request-id="${requestId}"]`).value;

                    const formData = new FormData();
                    formData.append('request_id', requestId);
                    formData.append('comment', comment);

                    const response = await fetch(`../../src/php/teacher/requests.php?action=${action}`, { method: 'POST', body: formData });
                    const data = await response.json();
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) { 
                        fetchRequests('pending'); 
                        fetchRequests('history');
                    } else {
                        target.disabled = false; // Re-enable on failure
                    }
                }
            });
        }
        
        // Initial data load
        fetchFilterData();
        if (isClassTeacher) {
            fetchRequests('pending');
            fetchRequests('history'); 
        }
        fetchRequests('absent');
    });
</script>

</body>
</html>