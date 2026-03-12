<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Not logged in - redirect to index.php with login modal
    header('Location: index.php?login=required');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data using MySQLi
$stmt = $conn->prepare("SELECT id, username, email, phone, gender, state, city, dist, pin, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    // User not found - clear session and redirect
    session_destroy();
    header('Location: index.php?login=required');
    exit;
}

$stmt->close();

// Check if profile picture exists
$profile_pic_path = "uploads/profiles/{$user_id}.jpg";
$has_profile_pic = file_exists($profile_pic_path);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - Smart Meter</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --nav-bg: #1e3a47;
            --nav-contrast: #ffffff;
            --panel-bg: #ffffff;
            --accent: #00bcd4;
            --accent-dark: #00838f;
            --muted: #6b7280;
            --max: 1100px;
            --bg: #f0f7fa;
            --card: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
        }

        body {
            font-family: 'Inter', system-ui, Segoe UI, Roboto, Arial;
            background: var(--bg);
            color: #0f172a;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        main {
            flex: 1;
            max-width: var(--max);
            margin: 2rem auto;
            padding: 1rem;
            width: 100%;
        }

        .account-container {
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        /* Profile Picture Card */
        .profile-card {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(8, 16, 20, 0.06);
            width: 100%;
            max-width: 300px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .profile-picture-container {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .profile-picture {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%);
            border: 4px solid var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-size: 3rem;
            color: var(--accent-dark);
            font-weight: 700;
        }

        .profile-picture img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-picture.empty::before {
            content: "👤";
        }

        .edit-button {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--accent);
            color: white;
            border: 3px solid var(--card);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(0, 188, 212, 0.3);
        }

        .edit-button:hover {
            background: var(--accent-dark);
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 188, 212, 0.4);
        }

        .edit-button:active {
            transform: scale(0.95);
        }

        .profile-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: #062a2f;
            margin-bottom: 0.5rem;
            word-break: break-word;
        }

        .profile-email {
            font-size: 0.9rem;
            color: var(--muted);
            margin-bottom: 1rem;
            word-break: break-all;
        }

        .member-since {
            font-size: 0.8rem;
            color: var(--muted);
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
            margin-top: 1rem;
            margin-bottom: 1rem;
        }

        /* Progress Indicator */
        .progress-section {
            display: none;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
        }

        .progress-section.show {
            display: block;
        }

        .progress-message {
            font-size: 0.85rem;
            color: #ef4444;
            font-weight: 600;
            margin-bottom: 0.75rem;
            text-align: center;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent), #06b6d4);
            border-radius: 4px;
            transition: width 0.3s ease;
            width: 0%;
        }

        .progress-text {
            font-size: 0.75rem;
            color: var(--muted);
            text-align: center;
            font-weight: 500;
        }

        /* Info Card */
        .info-card {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(8, 16, 20, 0.06);
            width: 100%;
            max-width: 600px;
        }

        .info-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .info-card h2 {
            font-size: 1.3rem;
            color: #062a2f;
            margin: 0;
        }

        .update-btn, .save-btn, .cancel-btn {
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.9rem;
        }

        .update-btn {
            background: var(--accent);
            color: white;
        }

        .update-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 188, 212, 0.3);
        }

        .save-btn {
            background: #34c759;
            color: white;
        }

        .save-btn:hover {
            background: #2d9f4a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 199, 89, 0.3);
        }

        .cancel-btn {
            background: #ef4444;
            color: white;
            margin-left: 0.5rem;
        }

        .cancel-btn:hover {
            background: #dc2626;
        }

        .info-value.editable {
            cursor: text;
            background: #ffffff;
            border: 2px solid var(--accent);
            padding: 0.8rem;
        }

        .info-value.editable:focus-within {
            background: #fafafa;
            box-shadow: 0 0 0 3px rgba(0, 188, 212, 0.1);
        }

        .editable-input {
            width: 100%;
            border: none;
            background: transparent;
            color: #1f2937;
            font-weight: 500;
            font-family: inherit;
            font-size: inherit;
            outline: none;
        }

        .editable-select {
            width: 100%;
            border: none;
            background: transparent;
            color: #1f2937;
            font-weight: 500;
            font-family: inherit;
            font-size: inherit;
            outline: none;
            cursor: pointer;
        }

        .button-container {
            margin-top: 1.5rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
        }

        .button-container.hidden {
            display: none;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .info-row {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .info-row.full {
            grid-column: 1 / -1;
        }

        .info-label {
            font-weight: 600;
            color: #6b7280;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.9rem 1rem;
            color: #1f2937;
            font-weight: 500;
            word-break: break-word;
            border-left: 4px solid var(--accent);
            min-height: 44px;
            display: flex;
            align-items: center;
        }

        .info-value.empty {
            color: var(--muted);
            font-style: italic;
        }

        /* File Input Styling */
        .hidden-file-input {
            display: none;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal.open {
            display: flex;
        }

        .modal-content {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            font-size: 1.3rem;
            font-weight: 700;
            color: #062a2f;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-close {
            background: transparent;
            border: none;
            font-size: 1.5rem;
            color: var(--muted);
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .modal-close:hover {
            color: var(--accent-dark);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border: 2px dashed var(--accent);
            border-radius: 8px;
            padding: 2rem;
            background: #f0f7fa;
            cursor: pointer;
            transition: all 0.2s ease;
            color: var(--accent-dark);
            font-weight: 600;
        }

        .file-input-label:hover {
            background: #e0f2f1;
            border-color: var(--accent-dark);
        }

        .button-group {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn {
            padding: 0.7rem 1.5rem;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
        }

        .btn-primary:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 188, 212, 0.3);
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #1f2937;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .account-container {
                flex-direction: column;
                align-items: center;
            }

            .info-card {
                max-width: 100%;
            }
        }

        @media (max-width: 640px) {
            main {
                margin: 1rem auto;
                padding: 0.5rem;
            }

            .profile-card, .info-card {
                padding: 1.5rem;
                border-radius: 12px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .profile-picture {
                width: 120px;
                height: 120px;
                font-size: 2.5rem;
            }

            .edit-button {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .profile-name {
                font-size: 1.2rem;
            }

            .modal-content {
                padding: 1.5rem;
            }
        }

        .loading {
            display: none;
            pointer-events: none;
            opacity: 0.6;
        }

        .loading.show {
            display: block;
        }
    </style>
</head>
<body>
    <?php include 'navbar_registered.php'; ?>

    <main>
        <div class="account-container">
            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-picture-container">
                    <div class="profile-picture<?php echo $has_profile_pic ? '' : ' empty'; ?>" id="profilePictureDisplay">
                        <?php if ($has_profile_pic): ?>
                            <img src="<?php echo htmlspecialchars($profile_pic_path); ?>?t=<?php echo time(); ?>" alt="Profile Picture">
                        <?php endif; ?>
                    </div>
                    <button class="edit-button" id="editProfileBtn" title="Edit profile picture">📷</button>
                </div>
                <div class="profile-name"><?php echo htmlspecialchars($user['username']); ?></div>
                <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                <div class="member-since">Member since<br><strong><?php echo htmlspecialchars(date('M d, Y', strtotime($user['created_at']))); ?></strong></div>
                <div class="progress-section" id="progressSection">
                    <div class="progress-message">Please complete your account.</div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>
                    <div class="progress-text"><span id="progressPercentage">0</span>% Complete</div>
                </div>
            </div>

            <!-- Info Card -->
            <div class="info-card">
                <div class="info-card-header">
                    <h2>Account Details</h2>
                    <button type="button" class="update-btn" id="updateBtn">Update</button>
                </div>
                <div class="info-grid">
                    <div class="info-row">
                        <span class="info-label">Name</span>
                        <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Email</span>
                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Phone</span>
                        <div class="info-value<?php echo empty($user['phone']) ? ' empty' : ''; ?>"><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></div>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Gender</span>
                        <div class="info-value<?php echo empty($user['gender']) ? ' empty' : ''; ?>" data-field="gender">
                            <span class="value-text"><?php echo htmlspecialchars($user['gender'] ?? 'Not set'); ?></span>
                        </div>
                    </div>

                    <div class="info-row">
                        <span class="info-label">State</span>
                        <div class="info-value<?php echo empty($user['state']) ? ' empty' : ''; ?>" data-field="state">
                            <span class="value-text"><?php echo htmlspecialchars($user['state'] ?? 'Not set'); ?></span>
                        </div>
                    </div>

                    <div class="info-row">
                        <span class="info-label">City</span>
                        <div class="info-value<?php echo empty($user['city']) ? ' empty' : ''; ?>" data-field="city">
                            <span class="value-text"><?php echo htmlspecialchars($user['city'] ?? 'Not set'); ?></span>
                        </div>
                    </div>

                    <div class="info-row">
                        <span class="info-label">District</span>
                        <div class="info-value<?php echo empty($user['dist']) ? ' empty' : ''; ?>" data-field="dist">
                            <span class="value-text"><?php echo htmlspecialchars($user['dist'] ?? 'Not set'); ?></span>
                        </div>
                    </div>

                    <div class="info-row">
                        <span class="info-label">PIN Code</span>
                        <div class="info-value<?php echo empty($user['pin']) ? ' empty' : ''; ?>" data-field="pin">
                            <span class="value-text"><?php echo htmlspecialchars($user['pin'] ?? 'Not set'); ?></span>
                        </div>
                    </div>
                </div>

                <div class="button-container hidden" id="buttonContainer">
                    <button type="button" class="save-btn" id="saveBtn">Save Changes</button>
                    <button type="button" class="cancel-btn" id="cancelBtn">Cancel</button>
                </div>
            </div>
        </div>
    </main>

    <!-- Profile Picture Upload Modal -->
    <div class="modal" id="uploadModal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Update Profile Picture</span>
                <button class="modal-close" id="closeModal">&times;</button>
            </div>
            <form id="uploadForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="profileInput" class="file-input-label">
                        <span>📁 Choose image or drag & drop</span>
                    </label>
                    <input type="file" id="profileInput" class="hidden-file-input" accept="image/jpeg,image/jpg,image/png,image/gif" required>
                    <small style="color: var(--muted); margin-top: 0.5rem; display: block; text-align: center;">
                        Supported: JPG, PNG, GIF (Max 5MB)
                    </small>
                </div>
                <div class="button-group">
                    <button type="button" class="btn btn-secondary" id="cancelUpload">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitUpload">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Gender options
        const genderOptions = ['Male', 'Female', 'Other', 'Prefer not to say'];
        let statesData = []; // Will be loaded from JSON file

        // Load states and districts from JSON file
        async function loadStatesAndDistricts() {
            try {
                const response = await fetch('states-and-districts.json');
                const data = await response.json();
                statesData = data.states || [];
                return statesData;
            } catch (error) {
                console.error('Error loading states data:', error);
                return [];
            }
        }

        // Get districts for a specific state
        function getDistrictsForState(stateName) {
            const state = statesData.find(s => s.state === stateName);
            return state ? state.districts : [];
        }



        // DOM Elements
        const updateBtn = document.getElementById('updateBtn');
        const saveBtn = document.getElementById('saveBtn');
        const cancelBtn = document.getElementById('cancelBtn');
        const buttonContainer = document.getElementById('buttonContainer');
        const infoValues = document.querySelectorAll('.info-value[data-field]');
        let isEditMode = false;

        // Load states on page load
        loadStatesAndDistricts();

        // Update button click handler
        updateBtn.addEventListener('click', () => {
            isEditMode = true;
            updateBtn.style.display = 'none';
            buttonContainer.classList.remove('hidden');
            
            infoValues.forEach(field => {
                makeFieldEditable(field);
            });
        });

        // Cancel button
        cancelBtn.addEventListener('click', () => {
            isEditMode = false;
            updateBtn.style.display = 'block';
            buttonContainer.classList.add('hidden');
            
            // Reload to revert changes
            location.reload();
        });

        // Save button
        saveBtn.addEventListener('click', saveChanges);

        // Function to calculate profile completion percentage
        function calculateProfileCompletion() {
            const fieldsToCheck = [
                { element: document.getElementById('profilePictureDisplay'), isEmpty: !document.getElementById('profilePictureDisplay').querySelector('img') },
                { element: document.querySelector('.info-value:nth-child(1)'), isEmpty: false }, // Name - always filled
                { element: document.querySelector('.info-value:nth-child(2)'), isEmpty: false }, // Email - always filled
                { element: document.querySelector('.info-value[data-field="phone"]') || document.querySelector('.info-value:nth-child(3)'), isEmpty: document.querySelector('.info-value:nth-child(3)')?.classList.contains('empty') },
                { element: document.querySelector('.info-value[data-field="gender"]') || document.querySelector('.info-value:nth-child(4)'), isEmpty: document.querySelector('.info-value:nth-child(4)')?.classList.contains('empty') },
                { element: document.querySelector('.info-value[data-field="state"]') || document.querySelector('.info-value:nth-child(5)'), isEmpty: document.querySelector('.info-value:nth-child(5)')?.classList.contains('empty') },
                { element: document.querySelector('.info-value[data-field="city"]') || document.querySelector('.info-value:nth-child(6)'), isEmpty: document.querySelector('.info-value:nth-child(6)')?.classList.contains('empty') },
                { element: document.querySelector('.info-value[data-field="dist"]') || document.querySelector('.info-value:nth-child(7)'), isEmpty: document.querySelector('.info-value:nth-child(7)')?.classList.contains('empty') },
                { element: document.querySelector('.info-value[data-field="pin"]') || document.querySelector('.info-value:nth-child(8)'), isEmpty: document.querySelector('.info-value:nth-child(8)')?.classList.contains('empty') }
            ];

            let filledCount = 0;
            const totalCount = fieldsToCheck.length;

            // Count filled fields
            filledCount += document.getElementById('profilePictureDisplay').querySelector('img') ? 1 : 0; // Profile picture
            filledCount += 1; // Name (always filled)
            filledCount += 1; // Email (always filled)
            filledCount += !document.querySelector('.info-value:nth-child(3)').classList.contains('empty') ? 1 : 0; // Phone
            filledCount += !document.querySelector('.info-value:nth-child(4)').classList.contains('empty') ? 1 : 0; // Gender
            filledCount += !document.querySelector('.info-value:nth-child(5)').classList.contains('empty') ? 1 : 0; // State
            filledCount += !document.querySelector('.info-value:nth-child(6)').classList.contains('empty') ? 1 : 0; // City
            filledCount += !document.querySelector('.info-value:nth-child(7)').classList.contains('empty') ? 1 : 0; // District
            filledCount += !document.querySelector('.info-value:nth-child(8)').classList.contains('empty') ? 1 : 0; // PIN

            const percentage = Math.round((filledCount / totalCount) * 100);

            return {
                percentage: percentage,
                isComplete: filledCount === totalCount
            };
        }

        // Function to update progress display
        function updateProgressDisplay() {
            const progressSection = document.getElementById('progressSection');
            const progressFill = document.getElementById('progressFill');
            const progressPercentage = document.getElementById('progressPercentage');

            const completion = calculateProfileCompletion();

            if (completion.isComplete) {
                progressSection.classList.remove('show');
            } else {
                progressSection.classList.add('show');
                progressFill.style.width = completion.percentage + '%';
                progressPercentage.textContent = completion.percentage;
            }
        }

        // Function to make field editable
        function makeFieldEditable(field) {
            const fieldName = field.dataset.field;
            const currentValue = field.querySelector('.value-text').textContent;
            const cleanValue = currentValue === 'Not set' ? '' : currentValue;

            field.classList.add('editable');
            field.innerHTML = '';

            if (fieldName === 'gender') {
                const select = document.createElement('select');
                select.className = 'editable-select';
                select.innerHTML = '<option value="">Not set</option>';
                
                genderOptions.forEach(gender => {
                    const option = document.createElement('option');
                    option.value = gender;
                    option.textContent = gender;
                    select.appendChild(option);
                });
                
                select.value = cleanValue;
                field.appendChild(select);

            } else if (fieldName === 'state') {
                const select = document.createElement('select');
                select.className = 'editable-select';
                select.innerHTML = '<option value="">Not set</option>';
                
                // Use data from JSON file
                statesData.forEach(stateObj => {
                    const option = document.createElement('option');
                    option.value = stateObj.state;
                    option.textContent = stateObj.state;
                    select.appendChild(option);
                });
                
                select.value = cleanValue;
                field.appendChild(select);

                // Update district dropdown when state changes
                select.addEventListener('change', (e) => {
                    const districtField = document.querySelector('.info-value[data-field="dist"]');
                    if (districtField && districtField.classList.contains('editable')) {
                        updateDistrictDropdown(e.target.value);
                    }
                });

            } else if (fieldName === 'dist') {
                const select = document.createElement('select');
                select.className = 'editable-select';
                select.innerHTML = '<option value="">Not set</option>';
                
                const stateField = document.querySelector('.info-value[data-field="state"]');
                const selectedState = stateField.querySelector('select')?.value;
                
                if (selectedState) {
                    const districts = getDistrictsForState(selectedState);
                    districts.forEach(district => {
                        const option = document.createElement('option');
                        option.value = district;
                        option.textContent = district;
                        select.appendChild(option);
                    });
                }
                
                select.value = cleanValue;
                field.appendChild(select);

            } else if (fieldName === 'pin') {
                const input = document.createElement('input');
                input.type = 'text';
                input.className = 'editable-input';
                input.placeholder = 'Enter 6-digit PIN';
                input.maxLength = '6';
                input.inputMode = 'numeric';
                input.value = cleanValue;
                
                input.addEventListener('input', () => {
                    input.value = input.value.replace(/\D/g, '').slice(0, 6);
                });
                
                field.appendChild(input);

            } else if (fieldName === 'city') {
                const input = document.createElement('input');
                input.type = 'text';
                input.className = 'editable-input';
                input.placeholder = 'Enter city name';
                input.value = cleanValue;
                field.appendChild(input);
            }
        }

        // Function to update district dropdown based on selected state
        function updateDistrictDropdown(state) {
            const districtField = document.querySelector('.info-value[data-field="dist"]');
            const select = districtField.querySelector('select');
            
            if (!select) return;
            
            select.innerHTML = '<option value="">Not set</option>';
            
            if (state) {
                const districts = getDistrictsForState(state);
                districts.forEach(district => {
                    const option = document.createElement('option');
                    option.value = district;
                    option.textContent = district;
                    select.appendChild(option);
                });
            }
            
            select.value = '';
        }

        // Function to save changes
        async function saveChanges() {
            const genderField = document.querySelector('.info-value[data-field="gender"]');
            const stateField = document.querySelector('.info-value[data-field="state"]');
            const cityField = document.querySelector('.info-value[data-field="city"]');
            const districtField = document.querySelector('.info-value[data-field="dist"]');
            const pinField = document.querySelector('.info-value[data-field="pin"]');

            const gender = genderField.querySelector('select').value || '';
            const state = stateField.querySelector('select').value || '';
            const city = cityField.querySelector('input').value.trim() || '';
            const district = districtField.querySelector('select').value || '';
            const pin = pinField.querySelector('input').value.trim() || '';

            // Accept any PIN code if provided
            // No validation required - any postal code is accepted

            // Prepare data for saving
            const formData = new FormData();
            formData.append('gender', gender);
            formData.append('state', state);
            formData.append('city', city);
            formData.append('dist', district);
            formData.append('pin', pin);

            try {
                const response = await fetch('update_user_details.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    alert('Details updated successfully!');
                    // Update progress display before reloading
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    alert('Error: ' + (data.message || 'Failed to update details'));
                }
            } catch (error) {
                console.error('Error saving changes:', error);
                alert('Error saving changes: ' + error.message);
            }
        }

        // Profile picture upload functionality (existing code)
        const editBtn = document.getElementById('editProfileBtn');
        const modal = document.getElementById('uploadModal');
        const closeModal = document.getElementById('closeModal');
        const fileInput = document.getElementById('profileInput');
        const uploadForm = document.getElementById('uploadForm');
        const cancelUploadBtn = document.getElementById('cancelUpload');
        const fileLabel = document.querySelector('.file-input-label');

        // Open modal
        editBtn.addEventListener('click', () => {
            modal.classList.add('open');
            fileInput.focus();
        });

        // Close modal
        closeModal.addEventListener('click', () => {
            modal.classList.remove('open');
            fileInput.value = '';
        });

        cancelUploadBtn.addEventListener('click', () => {
            modal.classList.remove('open');
            fileInput.value = '';
        });

        // Close modal on backdrop click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('open');
                fileInput.value = '';
            }
        });

        // File input click
        fileLabel.addEventListener('click', (e) => {
            fileInput.click();
        });

        // Drag and drop
        fileLabel.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileLabel.style.background = '#e0f2f1';
            fileLabel.style.borderColor = 'var(--accent-dark)';
        });

        fileLabel.addEventListener('dragleave', () => {
            fileLabel.style.background = '#f0f7fa';
            fileLabel.style.borderColor = 'var(--accent)';
        });

        fileLabel.addEventListener('drop', (e) => {
            e.preventDefault();
            fileLabel.style.background = '#f0f7fa';
            fileLabel.style.borderColor = 'var(--accent)';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
            }
        });

        // Form submission
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const file = fileInput.files[0];
            if (!file) {
                alert('Please select an image');
                return;
            }

            // Validate file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                return;
            }

            // Validate file type
            if (!['image/jpeg', 'image/jpg', 'image/png', 'image/gif'].includes(file.type)) {
                alert('Please select a valid image file (JPG, PNG, or GIF)');
                return;
            }

            const formDataImg = new FormData();
            formDataImg.append('profile_picture', file);

            try {
                const response = await fetch('upload_profile_picture.php', {
                    method: 'POST',
                    body: formDataImg
                });

                const data = await response.json();

                if (data.success) {
                    // Update the profile picture display
                    const profileDisplay = document.getElementById('profilePictureDisplay');
                    profileDisplay.classList.remove('empty');
                    
                    // Create img element
                    const imgElement = document.createElement('img');
                    imgElement.src = data.image_path + '?t=' + new Date().getTime();
                    imgElement.alt = 'Profile Picture';
                    
                    // Clear existing content and add image
                    profileDisplay.innerHTML = '';
                    profileDisplay.appendChild(imgElement);

                    // Close modal
                    modal.classList.remove('open');
                    fileInput.value = '';

                    alert('Profile picture updated successfully!');
                } else {
                    alert('Error: ' + (data.message || 'Failed to upload image'));
                }
            } catch (error) {
                console.error('Upload error:', error);
                alert('Error uploading image: ' + error.message);
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('open')) {
                modal.classList.remove('open');
                fileInput.value = '';
            }
        });

        // Initialize progress display on page load
        updateProgressDisplay();

        // Update progress display after profile picture upload
        const originalUploadCheck = uploadForm.onsubmit;
        uploadForm.addEventListener('submit', (e) => {
            setTimeout(() => {
                updateProgressDisplay();
            }, 500);
        });
    </script>
</body>
</html>