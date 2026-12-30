param(
    [string]$ConnectionFile = (Join-Path $PSScriptRoot '..\..\RestaurantManagementNew\Connection.cs'),
    [string]$OutputDirectory = (Join-Path $PSScriptRoot '..\storage\app\private\legacy-snapshot')
)
$ErrorActionPreference='Stop'
$source=Get-Content $ConnectionFile -Raw
$builder=New-Object System.Data.SqlClient.SqlConnectionStringBuilder
foreach($pair in @(@('Data Source','ServerName'),@('Initial Catalog','DBName'),@('User ID','DBUserName'),@('Password','DBPassword'))) {
    $pattern='(?m)^\s*public static string '+$pair[1]+' = "([^"]+)"'
    $value=[regex]::Match($source,$pattern).Groups[1].Value
    if(!$value){throw "Missing connection setting $($pair[1])"}
    $builder[$pair[0]]=$value
}
$builder['Connect Timeout']=10
$conn=New-Object System.Data.SqlClient.SqlConnection $builder.ConnectionString
[System.IO.Directory]::CreateDirectory($OutputDirectory) | Out-Null
$encoding=New-Object System.Text.UTF8Encoding $false
try {
    $conn.Open()
    $cmd=$conn.CreateCommand()
    $cmd.CommandText="SELECT TABLE_SCHEMA,TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE='BASE TABLE' AND TABLE_NAME NOT IN ('UserDetails','PermissionMap','PermissionList') ORDER BY TABLE_NAME"
    $r=$cmd.ExecuteReader(); $tables=@()
    while($r.Read()) {$tables+=[pscustomobject]@{schema=$r.GetString(0);name=$r.GetString(1)}}
    $r.Close()
    $manifest=[ordered]@{}
    foreach($table in $tables) {
        $schema=$table.schema; $name=$table.name
        if($schema -notmatch '^\w+$' -or $name -notmatch '^\w+$'){throw 'Unexpected table name'}
        $cmd.CommandText="SELECT * FROM [$schema].[$name]"
        $cmd.CommandTimeout=60
        $r=$cmd.ExecuteReader(); $rows=New-Object 'System.Collections.Generic.List[object]'
        try {
            while($r.Read()) {
                $row=[ordered]@{}
                for($i=0;$i -lt $r.FieldCount;$i++){
                    $v=$r.GetValue($i)
                    if($v -is [DBNull]){$v=$null}
                    elseif($v -is [byte[]]){$v=[Convert]::ToBase64String($v)}
                    elseif($v -is [DateTime]){$v=$v.ToString('yyyy-MM-ddTHH:mm:ss.fffffff',[Globalization.CultureInfo]::InvariantCulture)}
                    elseif($v -is [TimeSpan]){$v=$v.ToString()}
                    elseif($v -is [decimal]){$v=$v.ToString([Globalization.CultureInfo]::InvariantCulture)}
                    $row[$r.GetName($i)]=$v
                }
                $rows.Add($row)
            }
        } finally {$r.Close()}
        $json=ConvertTo-Json -InputObject $rows.ToArray() -Depth 6 -Compress
        $path=Join-Path $OutputDirectory ($name+'.json')
        [System.IO.File]::WriteAllText($path,$json,$encoding)
        $manifest[$name]=[ordered]@{count=$rows.Count;sha256=(Get-FileHash $path -Algorithm SHA256).Hash}
        Write-Output "$name : $($rows.Count)"
    }
    [System.IO.File]::WriteAllText((Join-Path $OutputDirectory 'manifest.json'),(ConvertTo-Json $manifest -Depth 5),$encoding)
} finally {$conn.Dispose()}
