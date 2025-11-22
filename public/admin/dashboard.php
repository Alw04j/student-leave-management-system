<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/../../src/php/utils/session.php';
checkSession('admin');
$pageTitle = 'Admin Dashboard';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <script src="../js/tailwindcss.js"></script>
    <style>
        @keyframes slide-in { from { transform: translateX(100%); opacity: 0 } to { transform: translateX(0); opacity: 1 } }
        .animate-slide-in { animation: slide-in 0.3s ease forwards; }
        #class-program-tabs::-webkit-scrollbar { display: none; }
        #class-program-tabs { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-gray-100">

<?php require_once __DIR__ . '/../../src/php/utils/header.php'; ?>

<main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
    <div id="toastContainer" class="fixed top-20 right-5 space-y-2 z-50"></div>

    <div class="space-y-8">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h1 class="text-3xl font-bold text-gray-800">Admin Dashboard</h1>
        </div>

        <!-- User Management Section -->
        <div class="bg-white p-6 rounded-lg shadow-md">
             <h2 class="text-2xl font-bold text-gray-800 mb-6">User Management</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div>
                    <h3 class="text-xl font-semibold text-gray-700 mb-4">Create New User</h3>
                    <form id="userForm" class="space-y-4 max-w-md" novalidate>
                        <select id="userType" class="w-full p-2 border rounded-md">
                            <option value="">-- Choose role --</option>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            <option value="admin">Admin</option>
                        </select>
                        <input name="name" placeholder="Full name" required class="w-full p-2 border rounded-md" />
                        <input name="email" type="email" placeholder="Email" required class="w-full p-2 border rounded-md" />
                        <select name="class_id" id="classSelect" class="w-full p-2 border rounded-md hidden"></select>
                        <select name="department_id" id="departmentSelect" class="w-full p-2 border rounded-md hidden"></select>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md">Create User</button>
                    </form>
                </div>
                <div>
                    <h3 class="text-xl font-semibold text-gray-700 mb-4">Import Users from CSV</h3>
                    <p class="text-sm text-gray-600 mb-4">Columns: name, email, role, class_id (opt), department_id (opt).</p>
                    <form id="importForm" enctype="multipart/form-data" class="space-y-4 max-w-md">
                        <input type="file" name="user_csv" accept=".csv" required class="w-full p-2 border rounded-md file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"/>
                        <button type="submit" class="bg-teal-600 text-white px-4 py-2 rounded-md">Import Users</button>
                    </form>
                    <div id="importReport" class="mt-4 text-sm"></div>
                </div>
            </div>
            <div class="mt-8 space-y-6">
                <!-- User Tables (ID column removed) -->
                <div>
                    <h3 class="text-lg font-semibold mb-2">Students</h3>
                    <div class="overflow-x-auto"><table class="min-w-full table-auto border border-gray-200"><thead class="bg-gray-50"><tr><th class="px-4 py-2 border">Name</th><th class="px-4 py-2 border">Email</th><th class="px-4 py-2 border">Class</th><th class="px-4 py-2 border">Actions</th></tr></thead><tbody id="studentsTable"></tbody></table></div>
                </div>
                <div>
                    <h3 class="text-lg font-semibold mb-2">Teachers</h3>
                    <div class="overflow-x-auto"><table class="min-w-full table-auto border border-gray-200"><thead class="bg-gray-50"><tr><th class="px-4 py-2 border">Name</th><th class="px-4 py-2 border">Email</th><th class="px-4 py-2 border">Department</th><th class="px-4 py-2 border">Actions</th></tr></thead><tbody id="teachersTable"></tbody></table></div>
                </div>
                <div>
                    <h3 class="text-lg font-semibold mb-2">Admins</h3>
                    <div class="overflow-x-auto"><table class="min-w-full table-auto border border-gray-200"><thead class="bg-gray-50"><tr><th class="px-4 py-2 border">Name</th><th class="px-4 py-2 border">Email</th><th class="px-4 py-2 border">Actions</th></tr></thead><tbody id="adminsTable"></tbody></table></div>
                </div>
            </div>
        </div>

        <!-- Academic Structure Management Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div id="class-management-section" class="bg-white p-6 rounded-lg shadow-md md:col-span-2">
                 <h2 class="text-2xl font-bold text-gray-800 mb-6">Class Management</h2>
                <form id="classForm" class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end mb-6" novalidate>
                    <div class="md:col-span-2">
                        <label for="classDegreeSelect" class="block text-sm font-medium text-gray-700">Degree</label>
                        <select id="classDegreeSelect" name="degree_id" required class="mt-1 block w-full p-2 border rounded-md"></select>
                    </div>
                    
                    <div>
                        <label for="yearSelect" class="block text-sm font-medium text-gray-700">Year</label>
                        <select id="yearSelect" name="year" required class="mt-1 block w-full p-2 border rounded-md">
                            <option value="">Year</option>
                            <option value="1">1st</option>
                            <option value="2">2nd</option>
                            <option value="3">3rd</option>
                        </select>
                    </div>
                    <div>
                        <label for="divisionSelect" class="block text-sm font-medium text-gray-700">Division</label>
                        <select id="divisionSelect" name="division" required class="mt-1 block w-full p-2 border rounded-md">
                            <option value="A">A</option>
                            <option value="B">B</option>
                        </select>
                    </div>
                    <div class="md:col-span-1">
                        <label for="classTeacherSelect" class="block text-sm font-medium text-gray-700">Teacher (Opt.)</label>
                        <select name="teacher_id" id="classTeacherSelect" class="mt-1 block w-full p-2 border rounded-md"></select>
                    </div>
                    <div>
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md w-full">Create Class</button>
                    </div>
                </form>

                 <div class="mt-6">
                    <div class="border-b border-gray-200">
                        <nav id="class-program-tabs" class="-mb-px flex space-x-6 overflow-x-auto"></nav>
                    </div>
                    <div id="class-program-content" class="mt-4"></div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Department / Major Management</h2>
                <form id="departmentForm" class="space-y-4" novalidate>
                    <input name="dept_name" placeholder="Department Name" required class="w-full p-2 border rounded-md" />
                    <input name="abbreviation" placeholder="Abbreviation (e.g., CS, BCA)" required class="w-full p-2 border rounded-md" />
        
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-md">Create Department</button>
                </form>
                <div class="mt-6 overflow-x-auto">
                    <table class="min-w-full table-auto border border-gray-200">
                        <thead class="bg-gray-50"><tr><th class="px-4 py-2 border">ID</th><th class="px-4 py-2 border">Department Name</th><th class="px-4 py-2 border">Actions</th></tr></thead>
                        <tbody id="departmentsTable"></tbody>
                    </table>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Degree Management</h2>
                <form id="degreeForm" class="space-y-4" novalidate>
                    <input name="name" placeholder="Degree Name (e.g., Bachelor of Science)" required class="w-full p-2 border rounded-md" />
                    <input name="abbreviation" placeholder="Abbreviation (e.g., BSc)" required class="w-full p-2 border rounded-md" />
                    <select name="level" required class="w-full p-2 border rounded-md">
                        <option value="">-- Select Level --</option>
                        <option value="UG">Undergraduate (UG)</option>
                        <option value="PG">Postgraduate (PG)</option>
                    </select>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">Create Degree</button>
                </form>
                <div class="mt-6 overflow-x-auto">
                    <table class="min-w-full table-auto border border-gray-200">
                        <thead class="bg-gray-50"><tr><th class="px-4 py-2 border">Name</th><th class="px-4 py-2 border">Abbr.</th><th class="px-4 py-2 border">Level</th><th class="px-4 py-2 border">Actions</th></tr></thead>
                        <tbody id="degreesTable"></tbody>
                    </table>
                </div>
            </div>

             <div class="bg-white p-6 rounded-lg shadow-md md:col-span-2">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Academic Program Management</h2>
                <form id="programForm" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end" novalidate>
                    <div class="md:col-span-1">
                        <label for="degreeSelect" class="block text-sm font-medium text-gray-700">Degree</label>
                        <select id="degreeSelect" name="degree_id" required class="mt-1 block w-full p-2 border rounded-md"></select>
                    </div>
                     <div class="md:col-span-1">
                        <label for="programDepartmentSelect" class="block text-sm font-medium text-gray-700">Department/Major</label>
                        <select id="programDepartmentSelect" name="department_id" required class="mt-1 block w-full p-2 border rounded-md"></select>
                    </div>
                    <div>
                         <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md w-full">Create Program</button>
                    </div>
                </form>
                <div class="mt-6 overflow-x-auto">
                    <table class="min-w-full table-auto border border-gray-200">
                        <thead class="bg-gray-50"><tr><th class="px-4 py-2 border">Program Name</th><th class="px-4 py-2 border">Actions</th></tr></thead>
                        <tbody id="programsTable"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md relative shadow-xl">
            <h2 id="editTitle" class="text-xl font-semibold mb-4">Edit</h2>
            <form id="editForm" class="space-y-4">
                <input type="hidden" name="id" />
                <div id="editFields" class="space-y-3"></div>
                <div class="flex justify-end gap-2 pt-4">
                    <button type="button" id="cancelEditBtn" class="px-4 py-2 bg-gray-200 rounded-md">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `px-4 py-2 rounded shadow-lg text-white ${type === 'success' ? 'bg-green-500' : 'bg-red-500'} animate-slide-in`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => {
            toast.style.transition = 'opacity 0.5s ease';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Form references
        const userForm = document.getElementById('userForm');
        const classForm = document.getElementById('classForm');
        const departmentForm = document.getElementById('departmentForm');
        const importForm = document.getElementById('importForm');
        const degreeForm = document.getElementById('degreeForm');
        const programForm = document.getElementById('programForm');
        
        // Global data arrays
        let classes = [], departments = [], users = [], programs = [], degrees = [];

        async function fetchData() {
            try {
                const [clsRes, deptRes, usrRes, progRes, degRes] = await Promise.all([
                    fetch('../../src/php/admin/classes.php?action=list'),
                    fetch('../../src/php/admin/departments.php?action=list'),
                    fetch('../../src/php/admin/account.php?action=list'),
                    fetch('../../src/php/admin/programs.php'),
                    fetch('../../src/php/admin/degrees.php')
                ]);
                classes = await clsRes.json();
                departments = await deptRes.json();
                users = await usrRes.json();
                programs = await progRes.json();
                degrees = (await degRes.json()).data;
                
                populateAllSelects();
                renderAllTables();
            } catch (err) {
                showToast('Failed to fetch initial data. Check backend scripts.', 'error');
                console.error("Fetch Error:", err);
            }
        }

        function populateAllSelects() {
            const assignedTeacherIds = classes.map(c => c.teacher_id).filter(id => id);
            const availableTeachers = users.filter(u => u.role === 'teacher' && !assignedTeacherIds.includes(u.id.toString()));
            
            populateSelect('classSelect', classes, 'Select Class', 'full_name');
            populateSelect('departmentSelect', departments, 'Select Department', 'name');
            populateSelect('classDegreeSelect', degrees, 'Select Degree', 'name');
            populateSelect('classTeacherSelect', availableTeachers, 'Select Teacher', 'name');
            populateSelect('degreeSelect', degrees, 'Select Degree', 'name');
            populateSelect('programDepartmentSelect', departments, 'Select Department', 'name');
        }
        
        function populateSelect(id, data, defaultText, nameField) {
            const sel = document.getElementById(id);
            if (!sel) return;
            sel.innerHTML = `<option value="">-- ${defaultText} --</option>`;
            if (Array.isArray(data)) {
                data.forEach(item => sel.appendChild(new Option(item[nameField], item.id)));
            }
        }

        function renderAllTables() {
            const currentUserId = "<?php echo $_SESSION['user']['id']; ?>";
            renderTable('studentsTable', users.filter(u => u.role === 'student'), ['name', 'email', 'class_name'], 'user', currentUserId);
            renderTable('teachersTable', users.filter(u => u.role === 'teacher'), ['name', 'email', 'department_name'], 'user', currentUserId);
            renderTable('adminsTable', users.filter(u => u.role === 'admin'), ['name', 'email'], 'user', currentUserId);
            renderTable('departmentsTable', departments, ['id', 'name'], 'department', null);
            renderClassTablesByDegree();
            renderDegreesTable();
            renderProgramsTable();
        }
        
        // SECURE VERSION for admin/dashboard.php

        function renderTable(tbodyId, data, columns, type, currentUserId) {
            const tbody = document.getElementById(tbodyId);
            if (!tbody || !Array.isArray(data)) return;

            // 1. Clear the table body safely
            tbody.innerHTML = '';

            // 2. Loop through each row of data
            data.forEach(row => {
                // 3. Create a new table row element
                const tr = document.createElement('tr');

                // 4. Create and append data cells securely
                columns.forEach(col => {
                    const td = document.createElement('td');
                    td.className = 'px-4 py-2 border';
                    
                    // --- THE FIX ---
                    // Use .textContent to safely insert data as plain text
                    td.textContent = row[col] || 'N/A'; 
                    
                    tr.appendChild(td);
                });

                // 5. Create and append the action cell
                const actionCell = document.createElement('td');
                actionCell.className = 'px-4 py-2 border';
                actionCell.dataset.id = row.id;
                actionCell.dataset.type = type;

                const isCurrentUserRow = currentUserId && row.id == currentUserId;
                
                if (!isCurrentUserRow) {
                    // This is safe, as it's your own HTML, not from the DB
                    actionCell.innerHTML = `<button class="bg-yellow-400 px-2 py-1 rounded edit-btn">Edit</button> <button class="bg-red-600 text-white px-2 py-1 rounded delete-btn">Delete</button>`;
                }
                
                tr.appendChild(actionCell);

                // 6. Append the new secure row to the table body
                tbody.appendChild(tr);
            });
        }

        // --- SECURE RENDER DEGREES TABLE ---
        function renderDegreesTable() {
            const tbody = document.getElementById('degreesTable');
            tbody.innerHTML = '';
            if (degrees) {
                degrees.forEach(row => {
                    const tr = document.createElement('tr');
                    
                    const tdName = document.createElement('td');
                    tdName.className = 'px-4 py-2 border';
                    tdName.textContent = row.name; // SECURE
                    tr.appendChild(tdName);

                    const tdAbbr = document.createElement('td');
                    tdAbbr.className = 'px-4 py-2 border';
                    tdAbbr.textContent = row.abbreviation; // SECURE
                    tr.appendChild(tdAbbr);

                    const tdLevel = document.createElement('td');
                    tdLevel.className = 'px-4 py-2 border';
                    tdLevel.textContent = row.level; // SECURE
                    tr.appendChild(tdLevel);

                    const tdActions = document.createElement('td');
                    tdActions.className = 'px-4 py-2 border';
                    tdActions.dataset.id = row.id;
                    tdActions.dataset.type = 'degree';
                    tdActions.innerHTML = `<button class="bg-red-600 text-white px-2 py-1 rounded delete-btn">Delete</button>`; // Safe
                    tr.appendChild(tdActions);

                    tbody.appendChild(tr);
                });
            }
        }

        // --- SECURE RENDER PROGRAMS TABLE ---
        function renderProgramsTable() {
            const tbody = document.getElementById('programsTable');
            tbody.innerHTML = '';
            programs.forEach(row => {
                const tr = document.createElement('tr');
                
                const tdName = document.createElement('td');
                tdName.className = 'px-4 py-2 border';
                tdName.textContent = row.full_name; // SECURE
                tr.appendChild(tdName);

                const tdActions = document.createElement('td');
                tdActions.className = 'px-4 py-2 border';
                tdActions.dataset.id = row.id;
                tdActions.dataset.type = 'program';
                tdActions.innerHTML = `<button class="bg-red-600 text-white px-2 py-1 rounded delete-btn">Delete</button>`; // Safe
                tr.appendChild(tdActions);

                tbody.appendChild(tr);
            });
        }
        

      
        // SECURE AND CORRECTED VERSION for admin/dashboard.php
        function renderClassTablesByDegree() {
            const degreeTabs = document.getElementById('class-program-tabs');
            const degreeContent = document.getElementById('class-program-content');
            if (!degreeTabs || !degreeContent) return;

            degreeTabs.innerHTML = '';
            degreeContent.innerHTML = '';
            let activeTabs = 0;

            // 1. Loop over DEGREES
            degrees.forEach((degree) => {
                const classesInDegree = classes.filter(c => c.degree_id == degree.id);
                if (classesInDegree.length === 0) return;

                // --- Tab Button Creation ---
                const tabButton = document.createElement('button');
                tabButton.className = `whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm`;
                tabButton.textContent = degree.name;
                tabButton.dataset.target = `degree-content-${degree.id}`;
                
                const contentDiv = document.createElement('div');
                contentDiv.id = `degree-content-${degree.id}`;

                // Set initial active state for the first tab
                if (activeTabs === 0) {
                    tabButton.classList.add('border-indigo-500', 'text-indigo-600');
                    tabButton.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                } else {
                    tabButton.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                    tabButton.classList.remove('border-indigo-500', 'text-indigo-600');
                    contentDiv.classList.add('hidden');
                }
                degreeTabs.appendChild(tabButton);
                activeTabs++;

                // --- TABLE BUILDING ---
                const table = document.createElement('table');
                table.className = 'min-w-full table-auto border border-gray-200';

                const thead = document.createElement('thead');
                thead.className = 'bg-gray-50';
                thead.innerHTML = `<tr>
                                    <th class="px-4 py-2 border">Class Name</th>
                                    <th class="px-4 py-2 border">Teacher</th>
                                    <th class="px-4 py-2 border">Actions</th>
                                </tr>`;

                const tbody = document.createElement('tbody');
                
                classesInDegree.forEach(row => {
                    const tr = document.createElement('tr');

                    const tdName = document.createElement('td');
                    tdName.className = 'px-4 py-2 border';
                    tdName.textContent = row.name; 
                    tr.appendChild(tdName);

                    const tdTeacher = document.createElement('td');
                    tdTeacher.className = 'px-4 py-2 border';
                    tdTeacher.textContent = row.teacher_name || 'N/A';
                    tr.appendChild(tdTeacher);

                    const tdAction = document.createElement('td');
                    tdAction.className = 'px-4 py-2 border';
                    tdAction.dataset.id = row.id;
                    tdAction.dataset.type = 'class';
                    tdAction.innerHTML = `<button class="bg-yellow-400 px-2 py-1 rounded edit-btn">Edit</button> 
                                        <button class="bg-red-600 text-white px-2 py-1 rounded delete-btn">Delete</button>`;
                    tr.appendChild(tdAction);
                    
                    tbody.appendChild(tr);
                });

                table.appendChild(thead);
                table.appendChild(tbody);
                contentDiv.appendChild(table);
                degreeContent.appendChild(contentDiv);

                // --- FIXED TAB EVENT LISTENER ---
                tabButton.addEventListener('click', () => {
                    // 1. Reset ALL buttons to "Inactive" style
                    degreeTabs.querySelectorAll('button').forEach(btn => {
                        btn.classList.remove('border-indigo-500', 'text-indigo-600');
                        btn.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                    });
                    
                    // 2. Hide ALL content
                    degreeContent.querySelectorAll('div').forEach(div => div.classList.add('hidden'));

                    // 3. Set THIS button to "Active" style (THE FIX IS HERE)
                    // We must REMOVE the gray classes so the Indigo classes show up
                    tabButton.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                    tabButton.classList.add('border-indigo-500', 'text-indigo-600');
                    
                    // 4. Show content
                    document.getElementById(tabButton.dataset.target).classList.remove('hidden');
                });
            });

            if (activeTabs === 0) {
                degreeContent.innerHTML = `<p class="text-gray-500 p-4">No classes have been created yet. Use the form above to create the first class.</p>`;
            }
        }

        document.body.addEventListener('click', function(e) {
            const target = e.target;
            const cell = target.closest('td[data-id]');
            if (!cell) return;
            const id = cell.dataset.id;
            const type = cell.dataset.type;
            if (target.classList.contains('edit-btn')) handleEdit(id, type);
            else if (target.classList.contains('delete-btn')) handleDelete(id, type);
        });
        
        document.getElementById('userType').addEventListener('change', (e) => {
            const role = e.target.value;
            document.getElementById('classSelect').classList.toggle('hidden', role !== 'student');
            document.getElementById('departmentSelect').classList.toggle('hidden', role !== 'teacher');
        });

        async function handleFormSubmit(form, url, method = 'POST') {
            const fd = new FormData(form);
            try {
                const res = await fetch(url, { method: method, body: fd });
                const data = await res.json();
                showToast(data.message, data.success ? 'success' : 'error');
                if (data.success) {
                    fetchData();
                    form.reset();
                    if(form.id === 'editForm') closeModal();
                }
            } catch (err) { showToast('Operation failed due to a server error.', 'error'); }
        }

        userForm.addEventListener('submit', e => { e.preventDefault(); handleFormSubmit(userForm, `../../src/php/admin/account.php?action=create&role=${document.getElementById('userType').value}`); });
        classForm.addEventListener('submit', e => { e.preventDefault(); handleFormSubmit(classForm, '../../src/php/admin/classes.php?action=create'); });
        departmentForm.addEventListener('submit', e => { e.preventDefault(); handleFormSubmit(departmentForm, '../../src/php/admin/departments.php?action=create'); });
        degreeForm.addEventListener('submit', e => { e.preventDefault(); handleFormSubmit(degreeForm, '../../src/php/admin/degrees.php'); });
        programForm.addEventListener('submit', e => { e.preventDefault(); handleFormSubmit(programForm, '../../src/php/admin/programs.php'); });
        
        async function handleDelete(id, type) {
            if (!confirm(`Are you sure you want to delete this ${type}?`)) return;
            const urls = {
                user: '../../src/php/admin/account.php?action=delete',
                class: '../../src/php/admin/classes.php?action=delete',
                department: '../../src/php/admin/departments.php?action=delete',
                program: '../../src/php/admin/programs.php',
                degree: '../../src/php/admin/degrees.php'
            };
            const url = urls[type];
            if (!url) return;
            const method = ['program', 'degree'].includes(type) ? 'DELETE' : 'POST';
            let body;
            const headers = {};
            if (method === 'POST') {
                body = new FormData();
                body.append('id', id);
            } else {
                body = `id=${id}`;
                headers['Content-Type'] = 'application/x-www-form-urlencoded';
            }
            try {
                const res = await fetch(url, { method, headers, body });
                const data = await res.json();
                showToast(data.message, data.success ? 'success' : 'error');
                if(data.success) fetchData();
            } catch (err) { showToast(`Failed to delete ${type}.`, 'error'); }
        }
        
        const editModal = document.getElementById('editModal');
        const editForm = document.getElementById('editForm');
        const editTitle = document.getElementById('editTitle');
        const editFields = document.getElementById('editFields');

        function openModal(title, fieldsHTML) {
            editTitle.textContent = `Edit ${title}`;
            editFields.innerHTML = fieldsHTML;
            editModal.classList.remove('hidden');
        }
        function closeModal() {
            editModal.classList.add('hidden');
        }
        document.getElementById('cancelEditBtn').addEventListener('click', closeModal);

        function handleEdit(id, type) {
            editForm.dataset.type = type;
            editForm.querySelector('input[name="id"]').value = id;
            let fieldsHTML = '';
            let title = '';

            if (type === 'user') {
                const user = users.find(u => u.id == id);
                if (!user) return;
                title = 'User';
                fieldsHTML = `<input type="text" name="name" value="${user.name}" class="w-full p-2 border rounded-md" required />
                              <input type="email" name="email" value="${user.email}" class="w-full p-2 border rounded-md" required />`;
                if (user.role === 'student') {
                    const classOptions = classes.map(c => `<option value="${c.id}" ${c.id == user.class_id ? 'selected' : ''}>${c.full_name}</option>`).join('');
                    fieldsHTML += `<select name="class_id" class="w-full p-2 border rounded-md"><option value="">-- No Class --</option>${classOptions}</select>`;
                } else if (user.role === 'teacher') {
                    const deptOptions = departments.map(d => `<option value="${d.id}" ${d.id == user.department_id ? 'selected' : ''}>${d.name}</option>`).join('');
                    fieldsHTML += `<select name="department_id" class="w-full p-2 border rounded-md"><option value="">-- No Department --</option>${deptOptions}</select>`;
                }
            } else if (type === 'class') {
                const cls = classes.find(c => c.id == id);
                if (!cls) return;
                title = 'Class';
                const assignedTeacherIds = classes.filter(c => c.teacher_id && c.id != id).map(c => c.teacher_id);
                const availableTeachers = users.filter(u => u.role === 'teacher' && (!assignedTeacherIds.includes(u.id.toString()) || u.id == cls.teacher_id));
                
                // CHANGED: Create degree options, not program options
                const degreeOptions = degrees.map(d => `<option value="${d.id}" ${d.id == cls.degree_id ? 'selected' : ''}>${d.name}</option>`).join(''); 
                
                const teacherOptions = availableTeachers.map(t => `<option value="${t.id}" ${t.id == cls.teacher_id ? 'selected' : ''}>${t.name}</option>`).join('');
                
                fieldsHTML = `<p class="text-sm text-gray-600">Note: Year and Division cannot be edited.</p>
                              <label class="block text-sm font-medium">Degree</label> <select name="degree_id" class="w-full p-2 border rounded-md">${degreeOptions}</select> <label class="block text-sm font-medium">Assigned Teacher</label>
                              <select name="teacher_id" class="w-full p-2 border rounded-md"><option value="">-- Unassign --</option>${teacherOptions}</select>`;
            } else if (type === 'department') {
                const dept = departments.find(d => d.id == id);
                if (!dept) return;
                title = 'Department';
                fieldsHTML = `
                    <input type="text" name="dept_name" value="${dept.name}" class="w-full p-2 border rounded-md" required />
                    <input type="text" name="abbreviation" value="${dept.abbreviation}" class="w-full p-2 border rounded-md" required />
                `;
            }
            openModal(title, fieldsHTML);
        }
        
        editForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const type = e.target.dataset.type;
            const urls = {
                user: '../../src/php/admin/account.php?action=update',
                class: '../../src/php/admin/classes.php?action=update',
                department: '../../src/php/admin/departments.php?action=update',
            };
            handleFormSubmit(editForm, urls[type]);
        });

        importForm.addEventListener('submit', e => { e.preventDefault(); handleImportSubmit(); });
        async function handleImportSubmit() {
            const reportDiv = document.getElementById('importReport');
            reportDiv.innerHTML = '';
            const fd = new FormData(importForm);
            try {
                const res = await fetch('../../src/php/admin/account.php?action=import', { method: 'POST', body: fd });
                const data = await res.json();
                showToast(data.message, data.success ? 'success' : 'error');
                if (data.details) {
                    let reportHTML = `<p class="font-semibold">✅ ${data.details.success_count} users imported.</p>`;
                    if (data.details.errors && data.details.errors.length > 0) {
                        reportHTML += `<p class="font-semibold mt-2 text-red-700">❌ ${data.details.errors.length} rows failed:</p>`;
                        reportHTML += '<ul class="list-disc list-inside text-red-600">';
                        data.details.errors.forEach(error => {
                            const sanitizedError = error.replace(/</g, "&lt;").replace(/>/g, "&gt;");
                            reportHTML += `<li>${sanitizedError}</li>`;
                        });
                        reportHTML += '</ul>';
                    }
                    reportDiv.innerHTML = reportHTML;
                }
                if (data.details && data.details.success_count > 0) fetchData();
                importForm.reset();
            } catch (err) { showToast('Failed to process import file.', 'error'); }
        }
        
        fetchData();
    });
</script>
</body>
</html>

