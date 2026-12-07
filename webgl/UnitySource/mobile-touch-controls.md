# WebGL mobile touch controls

The deployed WebGL build is generated from `PRJ_2Tab_550K/PRJ_2Tab_550K` in the Downloads workspace with Unity 2022.3.62f3.

The build at commit `5a8cc69a` changes four Unity source files:

- `Assets/Plugins/WebGL/NroWebLogin.jslib`: exports `NroIsTouchDevice`, which returns true when `(pointer: coarse)` matches or `navigator.maxTouchPoints > 0`.
- `Assets/Scripts/Assembly-CSharp/WebLoginBridge.cs`: imports that function and exposes the cached `IsTouchWeb` property.
- `Assets/Scripts/Assembly-CSharp/Game1/GameScr.cs` and `Game2/GameScr.cs`: after loading the saved analog setting, set `isAnalog = 1` for WebGL touch devices. This uses the game's existing joystick, fire and target controls without changing desktop input.

Build with `WebBuild.Build`, `NRO_WEBGL_SOCKET_URL=wss://nro2.online/game-ws/`, then deploy the generated `.data.gz`, `.framework.js.gz`, and `.wasm.gz` together with the matching `webgl/index.html` cache version.
