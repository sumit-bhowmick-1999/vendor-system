<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Vendor Registration</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<style>
body{
    background:#0f172a;
    color:#e5e7eb;
    font-family:Segoe UI;
}
.card{
    background:#020617;
    border-radius:14px;
    box-shadow:0 15px 40px rgba(0,0,0,.6);
}
.form-control, .form-select{
    background:#020617;
    color:#e5e7eb;
    border:1px solid #1e293b;
     border-color:#38bdf8;
}
.form-control:focus{
    border-color:#38bdf8;
    box-shadow:none;
}
.btn-primary{
    background:linear-gradient(135deg,#38bdf8,#2563eb);
    border:none;
}
label{font-size:14px;color:#94a3b8}
</style>
</head>

<body>


<div class="container py-5">
<div class="row justify-content-center">
<div class="col-lg-8">

<div class="card p-4">
<h3 class="mb-4 text-center" style="color:white;" >Vendor Registration</h3>
  <small style="color:white;">
  Instruction: Upload an image files (JPG, JPEG, or PNG format) with a maximum size of 4&nbsp;MB.
</small>

<br>
<form id="vendorForm" enctype="multipart/form-data">

<div class="row g-3">

<div class="col-md-6">
<label> Name</label>
<input type="text" name="vendor_name" class="form-control" required>
</div>

<div class="col-md-6">
<label>Type</label>
<select name="company_type" class="form-select" required>
<option value="">Select</option>
<option>Proprietorship</option>
<option>Partnership</option>
<option>Private Limited</option>
<option>LLP</option>
</select>
</div>

<div class="col-md-12">
<label>Address</label>
<textarea name="address" class="form-control" required></textarea>
</div>

<div class="col-md-6">
<label>Mobile</label>
<input type="text" name="mobile" class="form-control" required>
</div>

<div class="col-md-6">
<label>Email</label>
<input type="email" name="email" class="form-control" required>
</div>

<div class="col-md-6">
<label>PAN No</label>
<input type="text" name="pan_no" class="form-control" required>
</div>

<div class="col-md-6">
<label>PAN Image</label>
<input type="file" name="pan_image" class="form-control" required>
</div>

<div class="col-md-6">
<label>Trade License No</label>
<input type="text" name="trade_license_no" class="form-control" required>
</div>

<div class="col-md-6">
<label>Trade License Image</label>
<input type="file" name="vendor_image" class="form-control" required>
</div>

</div>

<button class="btn btn-primary w-100 mt-4">Register Now</button>

</form>

<div id="msg" class="mt-3 text-center"></div>

</div>
</div>
</div>
</div>

<script>
$("#vendorForm").submit(function(e){
    e.preventDefault();
    let formData = new FormData(this);

    $.ajax({
        url:"vendor-save.php",
        type:"POST",
        data:formData,
        contentType:false,
        processData:false,
        success:function(res){
            $("#msg").html(res);
            if(res.includes("success")){
                $("#vendorForm")[0].reset();
            }
        }
    });
});
</script>

</body>
</html>
