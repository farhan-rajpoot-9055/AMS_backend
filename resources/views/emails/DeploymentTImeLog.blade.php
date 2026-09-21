<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<link
    href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,300;1,500&display=swap"
    rel="stylesheet">

<body>
    <div style="float:left;width:100%;font-family: 'Roboto', sans-serif;">
        <div style="margin: 10px auto 10px auto;width: 600px;font-family: 'Roboto', sans-serif;">
            <div style="float:left;width:100%;box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.16);background-color: #FFF;padding: 5px 25px;font-family: 'Roboto', sans-serif;">
                <p style="font-size: 12px; margin-bottom: 20px;float:left;width:100%;color:#000000;">
                    Deployment Time Seeder is works on details which are mentioned below:
                </p>
                <div style="float:left;width:100%;margin-bottom: 10px;">
                    <p style="margin-bottom: 5px;color:#000000;">User: {{ $name }} ---> {{$user_id}}</p>
                    <p style="margin-bottom: 5px;color:#000000;">Organization: {{ $org_name }} ---> {{$org_id}}</p>
                </div>
            </div>
        </div>
    </div>
</body>

</html>