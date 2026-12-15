import { GlassButton } from '@glass/glass-button'

export default function ErrorPage({
  routeName,
  locale,
  logoUrl,
  homeLabel,
  title,
  message,
  description,
  loadingError,
  navigateHome,
}: {
  routeName: string
  locale: string
  logoUrl: string
  homeLabel: string
  title: string
  message: string
  description: string
  loadingError: string
  navigateHome: () => void
}) {
  if (routeName === 'bootstrap_error') {
    return <main className="react-bootstrap-error"><img src={logoUrl} alt="" width="36" height="36" /><h1 role="alert">{loadingError || (locale.startsWith('zh') ? '加载失败，请重试' : 'Unable to load this page. Please try again.')}</h1><GlassButton size="lg" material="tinted" onClick={navigateHome}>{homeLabel}</GlassButton></main>
  }
  return <main className="react-not-found">
    <span className="react-not-found__code">404</span>
    <p className="react-utility-eyebrow">{title}</p>
    <h1>{message}</h1>
    <p>{description}</p>
    <GlassButton size="lg" material="tinted" onClick={navigateHome}>{homeLabel}</GlassButton>
  </main>
}
