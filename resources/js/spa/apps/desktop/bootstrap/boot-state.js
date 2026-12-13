/*
 * App 启动 Promise 共享：桌面路由守卫据此等待 bootstrap 完成后再判定权限。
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
