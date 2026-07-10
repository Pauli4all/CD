# deploy.ps1 - SIMPLEST VERSION
$SSHKey = "C:/Users/HP/Desktop/azuredevops/DevOpsServer_key.pem"
$VMUser = "s12adams"
$VMIP = "20.102.112.233"

Write-Host "Deploying to Azure VM..." -ForegroundColor Yellow

# Save image
Write-Host "Saving Docker image..." -ForegroundColor Yellow
docker save -o myapp.tar halal_projects-web:latest

# Copy to Azure
Write-Host "Copying to Azure VM..." -ForegroundColor Yellow
scp -i $SSHKey myapp.tar "$VMUser@${VMIP}:~/"

# Deploy
Write-Host "Deploying on Azure VM..." -ForegroundColor Yellow
ssh -i $SSHKey "$VMUser@$VMIP" "docker load -i ~/myapp.tar && docker run -d --name halal_projects-web -p 80:80 --restart unless-stopped halal_projects-web:latest"

# Check status
Write-Host "Checking container status..." -ForegroundColor Yellow
ssh -i $SSHKey "$VMUser@$VMIP" "docker ps | grep halal_projects-web"

# Cleanup
Remove-Item myapp.tar -Force

Write-Host "Deployment complete!" -ForegroundColor Green
Write-Host "Access at: http://$VMIP" -ForegroundColor Cyan