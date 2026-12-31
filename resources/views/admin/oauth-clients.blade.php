@extends('layouts.admin')

@section('content')
    <div id="app">
        <oauth-clients
            :grant-types="@js($grantTypes)"
            :grant-type-hints="@js($grantTypeHints)"
            :default-grant-types="@js($defaultGrantTypes)"
            :scope-groups="@js($scopeGroups)"
            :default-scopes="@js($defaultScopes)"
            :groups="@js($groups)"
        ></oauth-clients>
    </div>
@endsection
