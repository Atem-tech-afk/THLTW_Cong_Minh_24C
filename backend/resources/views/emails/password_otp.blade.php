<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mã OTP đổi mật khẩu</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #222;">
    <p>Xin chào <strong>{{ $userName }}</strong>,</p>
    <p>Bạn vừa yêu cầu đổi mật khẩu tài khoản. Mã xác thực OTP của bạn là:</p>
    <p style="font-size: 24px; font-weight: bold; letter-spacing: 4px; color: #111;">
        {{ $otp }}
    </p>
    <p>Mã này có hiệu lực trong vòng <strong>10 phút</strong>. Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.</p>
</body>
</html>
