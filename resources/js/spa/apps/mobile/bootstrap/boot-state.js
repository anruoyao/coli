/*
 * App 启动 Promise 共享：路由守卫据此等待 bootstrap 完成后再判定访客权限。
 */
let resolveInitialBoot;
const initialBootGate = new Promise(resolve => {
    resolveInitialBoot = resolve;
});
export let appBootPromise = initialBootGate;

export function setAppBootPromise(promise)
{
    appBootPromise = Promise.resolve(promise);
    resolveInitialBoot(appBootPromise);
}
