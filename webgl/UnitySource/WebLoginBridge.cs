#if UNITY_WEBGL && !UNITY_EDITOR
using System.Runtime.InteropServices;
using UnityEngine;

public sealed class WebLoginBridge : MonoBehaviour
{
    [DllImport("__Internal")]
    private static extern void NroSetLoginVisible(int visible);

    [DllImport("__Internal")]
    private static extern int NroIsTouchDevice();

    private static bool? isTouchWeb;
    public static bool IsTouchWeb
    {
        get
        {
            if (!isTouchWeb.HasValue) isTouchWeb = NroIsTouchDevice() != 0;
            return isTouchWeb.Value;
        }
    }

    private bool? lastVisible;

    [RuntimeInitializeOnLoadMethod(RuntimeInitializeLoadType.BeforeSceneLoad)]
    private static void Create()
    {
        var gameObject = new GameObject("NROWebLoginBridge");
        DontDestroyOnLoad(gameObject);
        gameObject.AddComponent<WebLoginBridge>();
    }

    private void Update()
    {
        bool visible = Management.tab == TabType.Tab1
            ? Game1.GameCanvas.currentScreen is Game1.LoginScr
            : Game2.GameCanvas.currentScreen is Game2.LoginScr;
        if (lastVisible != visible)
        {
            lastVisible = visible;
            NroSetLoginVisible(visible ? 1 : 0);
        }
    }

    public void SetUsername(string value)
    {
        if (Management.tab == TabType.Tab1)
        {
            if (Game1.GameCanvas.currentScreen is Game1.LoginScr screen) screen.tfUser.setText(value);
        }
        else if (Game2.GameCanvas.currentScreen is Game2.LoginScr screen)
        {
            screen.tfUser.setText(value);
        }
    }

    public void SetPassword(string value)
    {
        if (Management.tab == TabType.Tab1)
        {
            if (Game1.GameCanvas.currentScreen is Game1.LoginScr screen) screen.tfPass.setText(value);
        }
        else if (Game2.GameCanvas.currentScreen is Game2.LoginScr screen)
        {
            screen.tfPass.setText(value);
        }
    }

    public void Submit()
    {
        if (Management.tab == TabType.Tab1)
        {
            if (Game1.GameCanvas.currentScreen is Game1.LoginScr screen) screen.doLogin();
        }
        else if (Game2.GameCanvas.currentScreen is Game2.LoginScr screen)
        {
            screen.doLogin();
        }
    }

    public void Back()
    {
        if (Management.tab == TabType.Tab1)
        {
            Game1.ServerListScreen.doUpdateServer();
            Game1.GameCanvas.serverScreen.switchToMe();
        }
        else
        {
            Game2.ServerListScreen.doUpdateServer();
            Game2.GameCanvas.serverScreen.switchToMe();
        }
    }
}
#endif
