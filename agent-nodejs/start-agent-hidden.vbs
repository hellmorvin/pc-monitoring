Option Explicit

Dim shell, fso, scriptDir, nodewPath, command
Set shell = CreateObject("WScript.Shell")
Set fso = CreateObject("Scripting.FileSystemObject")

scriptDir = fso.GetParentFolderName(WScript.ScriptFullName)
nodewPath = shell.ExpandEnvironmentStrings("%ProgramFiles%\nodejs\nodew.exe")

If Not fso.FileExists(nodewPath) Then
    nodewPath = shell.ExpandEnvironmentStrings("%ProgramFiles(x86)%\nodejs\nodew.exe")
End If

If fso.FileExists(nodewPath) Then
    command = """" & nodewPath & """ """ & scriptDir & "\agent.js"" --hidden"
Else
    command = "cmd /c node """ & scriptDir & "\agent.js"" --hidden"
End If

shell.CurrentDirectory = scriptDir
shell.Run command, 0, False
