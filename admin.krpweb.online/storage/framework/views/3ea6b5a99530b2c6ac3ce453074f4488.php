<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>KRPWEB.online</title>
    <style type="text/css">
        /* Küçük ekranlarda görsel tam genişlik */
        @media only screen and (max-width: 620px) {
            .email-outer { width: 100% !important; }
            .email-inner { width: 100% !important; max-width: 100% !important; }
            .flyer-img { width: 100% !important; max-width: 100% !important; height: auto !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#e8e8e8;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
    <table role="presentation" class="email-outer" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;mso-table-lspace:0pt;mso-table-rspace:0pt;background-color:#e8e8e8;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" class="email-inner" width="600" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;max-width:600px;width:100%;background-color:#ffffff;">
                    <tr>
                        <td align="center" style="padding:0;">
                            <a href="<?php echo e($flyerLink); ?>" target="_blank" rel="noopener noreferrer" style="display:block;text-decoration:none;border:0;">
                                <img class="flyer-img" src="<?php echo e($imageUrl); ?>" alt="KRPWEB.online — Web siteniz bugün yayında." width="600" style="display:block;width:100%;max-width:600px;height:auto;border:0;outline:none;-ms-interpolation-mode:bicubic;">
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/email/krp-flyer.blade.php ENDPATH**/ ?>