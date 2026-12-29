 $(document).ready(function() {

     $('#login-form').validate({

         rules: {
             email: { required: true },
             password: { required: true },
         },
         messages: {
             email: { required: "Please enter email" },
             password: { required: "Please enter password" },

         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });

     $('#change_password_form_id').validate({

         rules: {
             old_pass: { required: true },
             new_pass: { required: true },
             confirm_pass: { required: true, equalTo: '#new_pass' },
         },
         messages: {
             old_pass: { required: "Please enter old password" },
             new_pass: { required: "Please enter new password" },
             confirm_pass: { required: "Please enter confirm password", equalTo: "Password and confirm password are not same." },

         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });

     $('#AddEditHomeBannerId').validate({

         rules: {
             bannerTitle: { required: true },
             bannerImage: {
                 required: function() {
                     //console.log($('#hiddenbannerImage').attr('value'));
                     if ($('#hiddenbannerImage').attr('value') != "")
                         return false;
                     else
                         return true;
                 }
             },
         },
         messages: {
             bannerTitle: { required: "Please enter banner title." },
             bannerImage: { required: "Please choose banner image." },
         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });


     $('#AddEditserviceId').validate({

         rules: {
             category: { required: true },
             ServiceTitle: { required: true },
             ServiceDescription: { required: true },
             serviceImage: {
                 required: function() {
                     //console.log($('#hiddenbannerImage').attr('value'));
                     if ($('#hiddenserviceImage').attr('value') != "")
                         return false;
                     else
                         return true;
                 }
             },
         },
         messages: {
             category: { required: "Please choose service category." },
             ServiceTitle: { required: "Please enter service title." },
             ServiceDescription: { required: "Please enter service description." },
             serviceImage: { required: "Please choose service image." },
         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });


     $('#AddEditcategoryId').validate({

         rules: {
             categoryName: { required: true },
             categoryDescription: { required: true },
             categoryImage: {
                 required: function() {
                     //console.log($('#hiddenbannerImage').attr('value'));
                     if ($('#hiddencategoryImage').attr('value') != "")
                         return false;
                     else
                         return true;
                 }
             },
         },
         messages: {
             categoryName: { required: "Please enter category name." },
             categoryDescription: { required: "Please enter category description." },
             categoryImage: { required: "Please choose category image." },
         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });


      $('#reset-password-form').validate({

         rules: {
             new_pass: { required: true },
             confirm_pass: { required: true, equalTo: '#new_pass' },
         },
         messages: {
             new_pass: { required: "Please enter new password" },
             confirm_pass: { required: "Please enter confirm password", equalTo: "Password and confirm password are not same." },

         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });
     
     $('#AddEditAdminUserRole').validate({
         rules: {
            RoleName: { required: true }
         },
         messages: {
            RoleName: { required: "Please enter role name." }
         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });

    $('#ContactUs').validate({
         rules: {
            name: { required: true },
            email: { required: true, email: true },
            phone_no: { required: true },
            address: { required: true },
            message: { required: true },
            
         },
         messages: {
            name: { required: "Please enter name." },
            email: { required: "Please enter email.", email: "Please enter a valid email." },
            phone_no: { required: "Please enter phone no." },
            address: { required: "Please enter address." },
            message: { required: "Please enter message." },
         },
         highlight: function(element) {
             $(element).removeClass("error");
         }
     });
    

        
       

 });