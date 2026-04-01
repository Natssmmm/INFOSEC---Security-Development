<?php
    // user-management-page.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100vh;
            display: grid;
            place-items: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid black;
            padding: 8px 16px;
        }
        .flex-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        div.modal-overlay {
            padding: 32px;
            display: none;
            position: fixed;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: #ccc;
        }
        div.form-group {
            margin: 16px 0;
        }
        div.form-group input {
            width: 100%;
            padding: 8px;
        }
        div.modal button {
            width: 100%;
            background: #121691ff;
            color: #fff;
            padding: 16px;
            border: none;
        }
        #modal-close-btn {
            position: absolute;
            top: 0;
            right: 0;
            width: fit-content !important;
        }
        div.modal {
            display: grid;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="modal-overlay">
            <div class="modal">
                <div class="modal-header">
                    <h3>Add User</h3>
                    <button type="button" id="modal-close-btn">X</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username">
                    </div>
                    <div class="form-group">
                        <label for="email_address">Email Address</label>
                        <input type="text" name="email_address" id="email_address">
                    </div>
                    <div class="form-group">
                        <label for="mobile_number">Mobile Number</label>
                        <input type="text" name="mobile_number" id="mobile_number">
                    </div>
                    <div class="form-group">
                        <button type="button" id="submit-btn-form">Submit Form</button>
                    </div>
                </div>
            </div>
        </div>



        <div class="flex-group">
            <h3>Users Management</h3>
            <button type="button" id="show-modal-btn">Add User</button>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Ctr</th>
                    <th>Name</th>
                    <th>Email Address</th>
                    <th>Mobile Number</th>
                    <th>Create Date</th>
                </tr>
                <tbody id="users-tbl-rows"></tbody>
            </thead>
        </table>
    </div>
    <script src="js/users.js"></script>
</body>
</html>