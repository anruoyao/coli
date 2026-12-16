import { DesktopContextRailPlaceholder } from '../DesktopContextRail'
import { DesktopGlobalBarPlaceholder } from '../DesktopGlobalBar'
import { HomeStartup } from './HomeLoading'

type Props = {
  signedIn: boolean
  title: string
  loadingLabel: string
  logo?: string
  appName?: string
  navCount: number
}

export default function DesktopHomeStart({ signedIn, title, loadingLabel, logo, appName, navCount }: Props) {
  return (
    <div className="react-home-startup">
      <div className="ios-desktop-sidebar fixed inset-y-0 react-desktop-sidebar" aria-hidden="true">
        <div className="react-desktop-start-nav">
          <div className="react-desktop-brand">
            <span className="react-desktop-start-brand">
              {logo && <img src={logo} width="32" height="32" alt="" />}
              <span className="react-desktop-brand__name" data-logo={Boolean(logo)}>{appName}</span>
            </span>
          </div>
          <div className="react-desktop-navigation">
            {Array.from({ length: navCount }, (_, index) => (
              <div className={`react-desktop-navitem${index === 0 ? ' is-active' : ''}`} key={index}>
                <span className="react-desktop-start-nav-icon" />
                <span className="react-desktop-navitem__label react-context-skeleton-line" />
              </div>
            ))}
          </div>
        </div>
        <div className="react-desktop-start-mobilebar" />
      </div>
      <div className="react-desktop-route-frame">
        <div className="ios-desktop-app">
          <DesktopGlobalBarPlaceholder signedIn={signedIn} />
          <div className="ios-desktop-app__body">
            <div className="ios-desktop-page">
              <HomeStartup isGuest={!signedIn} title={title} loadingLabel={loadingLabel} />
            </div>
            <DesktopContextRailPlaceholder signedIn={signedIn} />
          </div>
        </div>
      </div>
    </div>
  )
}
