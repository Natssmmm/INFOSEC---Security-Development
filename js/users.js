$(document).ready(function(){
    function loadUsersTable() {
        $.ajax({
            url:"api/get-users.php",
            method:"GET",
            dataType:"json",
            success: function(data) {
                let rows = "";

                $.each(data, function(i, row){
                    let fullName = row.first_name + (row.middle_name ? ' ' + row.middle_name : '') + ' ' + row.last_name;
                    rows += `
                        <tr>
                            <td>${i+1}</td>
                            <td>${fullName}</td>
                            <td>${row.email_address}</td>
                            <td>${row.mobile_no}</td>
                            <td>${row.create_date}</td>
                        </tr>
                    `;
                });

                $("#users-tbl-rows").html(rows);
            }
        });
    }

    $("#show-modal-btn").click(function () {
        $(".modal-overlay").toggle();
    });

    $("#modal-close-btn").click(function () {
        $(".modal-overlay").toggle();
    });

    $("#submit-btn-form").click(function () {
        let username = $("#username").val();
        let email_address = $("#email_address").val();
        let mobile_number = $("#mobile_number").val();
        let first_name = username.split(' ')[0] || username;
        let last_name = username.split(' ').slice(1).join(' ') || '';

        $.ajax({
            url:"api/create-user.php",
            method:"POST",
            dataType:"json",
            contentType: "application/x-www-form-urlencoded",
            data: {
                first_name: first_name,
                middle_name: "",
                last_name: last_name,
                username: username,
                password: "password123",
                email_address: email_address,
                mobile_no: mobile_number,
            },
            dataType:"json",
            success: function (response) {
                if(response.success) {
                    alert("Success Inserting!");
                    loadUsersTable();
                    $(".modal-overlay").toggle();
                    $("#username").val("");
                    $("#email_address").val("");
                    $("#mobile_number").val("");
                } else {
                    alert("Sorry Failed!");
                }
            }
        });
    });

    loadUsersTable();
});