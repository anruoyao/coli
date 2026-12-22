import type { ReactNode } from 'react'

type LayoutProps = {
  title: string
  tabs?: ReactNode
  composer?: ReactNode
  stories?: ReactNode
  sourceTabs?: ReactNode
  children: ReactNode
}

export function HomeLayout({ title, tabs, composer, stories, sourceTabs, children }: LayoutProps) {
  return (
    <section className="react-home-page" aria-labelledby="react-home-title">
      <header className={`react-home-header${tabs ? ' react-home-header--with-tabs' : ''}`}>
        <h1 id="react-home-title">{title}</h1>
        {tabs}
      </header>
      {composer}
      {stories && (
        <div className="react-home-story-row">
          {stories}
        </div>
      )}
      {sourceTabs && <div className="react-home-source-row">{sourceTabs}</div>}
      <div className="react-home-timeline">
        {children}
      </div>
    </section>
  )
}

export function HomeFeedSkeleton({ label }: { label: string }) {
  return (
    <div className="react-home-feed" role="status" aria-label={label} aria-busy="true">
      {[true, false].map(hasMedia => (
        <div className="react-home-skeleton" key={String(hasMedia)} aria-hidden="true">
          <div className="react-home-skeleton__body">
            <div className="react-home-skeleton__author">
              <span className="react-home-skeleton__avatar react-home-placeholder" />
              <span className="react-home-skeleton__byline">
                <span className="react-home-placeholder" />
                <span className="react-home-placeholder" />
              </span>
            </div>
            {hasMedia && <div className="react-home-skeleton__media react-home-placeholder" />}
            <div className="react-home-skeleton__copy">
              <span className="react-home-placeholder" />
              {!hasMedia && <span className="react-home-placeholder" />}
            </div>
            <div className="react-home-skeleton__actions">
              {[0, 1, 2, 3].map(index => <span className="react-home-placeholder" key={index} />)}
            </div>
          </div>
          <span className="react-home-skeleton__menu react-home-placeholder" />
        </div>
      ))}
    </div>
  )
}

export function HomeStorySkeletons({ count }: { count: number }) {
  return Array.from({ length: count }, (_, index) => (
    <span className="react-home-story" key={index} aria-hidden="true">
      <span className="react-home-story__avatar react-home-placeholder" />
      <span className="react-home-story__caption react-home-placeholder" />
    </span>
  ))
}

export function HomeStorySkeletonTrack({ count }: { count: number }) {
  return <div className="react-home-stories__track">{HomeStorySkeletons({ count })}</div>
}

export function HomeStartup({ isGuest, title, loadingLabel }: { isGuest: boolean; title: string; loadingLabel: string }) {
  return (
    <HomeLayout
      title={title}
      tabs={!isGuest && <div className="react-home-tabs react-home-placeholder" aria-hidden="true" />}
      composer={!isGuest && (
        <div className="react-home-composer" aria-hidden="true">
          <span className="react-home-avatar react-home-placeholder" />
          <span className="react-home-composer__prompt react-home-placeholder" />
          <span className="react-home-composer__tools">
            <span className="react-home-placeholder" />
            <span className="react-home-placeholder" />
          </span>
        </div>
      )}
      stories={!isGuest && (
        <div className="react-home-stories" aria-hidden="true">
          <HomeStorySkeletonTrack count={5} />
        </div>
      )}
    >
      <HomeFeedSkeleton label={loadingLabel} />
    </HomeLayout>
  )
}
