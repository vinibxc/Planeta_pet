@echo off
setlocal

set "SERVIDOR=viniciusbxc@100.84.33.18"
set "DESTINO=/var/www/planeta_pet"
set "TAR=%TEMP%\planeta_deploy.tar"

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set "DATA=%%i"

echo ==================================================
echo   Atualizar site Planeta Pet
echo ==================================================
echo.

echo [1/5] Backup do site atual (pasta ~/backups no servidor)...
ssh %SERVIDOR% "mkdir -p ~/backups && cp -a %DESTINO% ~/backups/planeta_pet_%DATA%"
if errorlevel 1 (
    echo.
    echo Nao foi possivel fazer o backup.
    set "CONTINUAR="
    set /p CONTINUAR="Continuar mesmo assim? (S/N): "
    if /I not "%CONTINUAR%"=="S" goto fim
)
echo.

echo [2/5] Preparando os arquivos...
set "ENVIAR_MIDIA="
set /p ENVIAR_MIDIA="Enviar tambem as pastas img e audio? (S/N, padrao N): "

set "EXCL=--exclude=.git --exclude=Atualizar_site.bat --exclude=*.tar"
if /I not "%ENVIAR_MIDIA%"=="S" set "EXCL=%EXCL% --exclude=img --exclude=audio"

if exist "%TAR%" del "%TAR%"
pushd "%~dp0"
tar -cf "%TAR%" %EXCL% .
if errorlevel 1 (
    popd
    goto erro
)
popd
echo.

echo [3/5] Enviando para o servidor...
scp "%TAR%" %SERVIDOR%:/tmp/planeta_deploy.tar
if errorlevel 1 goto erro
echo.

echo [4/5] Aplicando os arquivos no site...
ssh %SERVIDOR% "tar -xf /tmp/planeta_deploy.tar -C %DESTINO% && rm -f /tmp/planeta_deploy.tar"
if errorlevel 1 goto erro
echo.

echo [5/5] Reiniciando o site...
ssh %SERVIDOR% "docker restart planeta-pet-site"
if errorlevel 1 echo Aviso: nao foi possivel reiniciar o container. Verifique o site.
echo.

if exist "%TAR%" del "%TAR%"
echo ==================================================
echo   Atualizacao concluida. Teste o site no navegador.
echo ==================================================
goto fim

:erro
echo.
echo *** ERRO durante a atualizacao. Veja a mensagem acima. ***
if exist "%TAR%" del "%TAR%"

:fim
echo.
pause